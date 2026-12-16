<?php
/**
* This file is part of the Agora-Project Software package
*
* @copyleft Agora-Project <https://www.agora-project.net>
* @license GNU General Public License (GPL-2.0)
*/


/*
 * MODELE DES UTILISATEURS
 */
class MdlUser extends MdlPerson
{
	const moduleName="user";
	const objectType="user";
	const dbTable="ap_user";
	const isSelectable=true;
	public static $requiredFields=["login","name"];//password facultatif si modification de l'user
	public static $sortFields=["name@@asc","name@@desc","firstName@@asc","firstName@@desc","civility@@asc","civility@@desc","postalCode@@asc","postalCode@@desc","city@@asc","city@@desc","country@@asc","country@@desc","function@@asc","function@@desc","companyOrganization@@asc","companyOrganization@@desc","dateCrea@@desc","dateCrea@@asc","lastConnection@@asc","lastConnection@@desc"];
	//Init le cache
	private $_userSpaces=null;
	private $_isAdminCurSpace=null;
	private $_usersVisibles=null;

	/********************************************************************************************************
	 * PHOTO D'UN UTILISATEUR
	 ********************************************************************************************************/
	public function pathProfileImg()
	{
		return PATH_MOD_USER.$this->_id."_thumb.jpg";
	}

	/********************************************************************************************************
	 * VERIFIE SI L'USER EST UN INVITÉ/GUEST
	 ********************************************************************************************************/
	public function isGuest()
	{
		return empty($this->_id);
	}

	/********************************************************************************************************
	 * VERIFIE SI L'USER EST BIEN IDENTIFIÉ (..SINON C'EST UN INVITÉ/GUEST)
	 ********************************************************************************************************/
	public function isUser()
	{
		return (!empty($this->_id));
	}

	/********************************************************************************************************
	 * VERIFIE SI L'USER EST UN ADMINISTRATEUR GÉNÉRAL
	 ********************************************************************************************************/
	public function isGeneralAdmin()
	{
		return (!empty($this->generalAdmin));
	}

	/********************************************************************************************************
	 * VERIFIE SI L'USER EST UN ADMINISTRATEUR DE L'ESPACE COURANT
	 ********************************************************************************************************/
	public function isSpaceAdmin()
	{
		if($this->_isAdminCurSpace===null)	{$this->_isAdminCurSpace=(Ctrl::$curSpace->accessRightUser($this)==2);}
		return $this->_isAdminCurSpace;
	}

	/********************************************************************************************************
	 * SURCHARGE : VERIF SI L'AUTEUR DE L'OBJET == L'USER CONNECTÉ
	 ********************************************************************************************************/
	public function isAutor(){
		return (Ctrl::$curUser->isUser() && ($this->_id==Ctrl::$curUser->_id || $this->_idUser==Ctrl::$curUser->_id));
	}

	/********************************************************************************************************
	 * SURCHARGE : DROIT D'ACCÈS À L'OBJET
	 ********************************************************************************************************/
	public function accessRight()
	{
		if($this->_accessRight===null){
			$this->_accessRight=parent::accessRight();						//Droit d'accès à l'user
			if(empty($this->_accessRight)){									//Pas d'accès : Ajoute l'accès en lecture pour le messenger
				foreach(Ctrl::$curUser->usersVisibles() as $tmpUser){		//Parcourt les "usersVisibles()" de l'user courant
					if($this->_id==$tmpUser->_id)  {$this->_accessRight=1;}
				}
			}
		}
		return $this->_accessRight;
	}

	/********************************************************************************************************
	 * SURCHARGE : DROIT D'ÉDITION => ACCÈS TOTAL
	 ********************************************************************************************************/
	public function editRight()
	{
		return ($this->accessRight()==3);
	}

	/********************************************************************************************************
	 * SURCHARGE : DROIT POUR L'USER COURANT DE CRÉER UN NOUVEL USER (cf "editRight()" => "accessRight()")
	 ********************************************************************************************************/
	public function createRight()
	{
		if($this->_id==0 &&  (Ctrl::$curUser->isSpaceAdmin() || static::confirmInvitation()))	{return true;}	//Admin d'espace / Invitation valide
		else																					{return false;}
	}

	/********************************************************************************************************
	 * SURCHARGE : DROIT DE SUPPRESSION
	 ********************************************************************************************************/
	public function deleteRight()
	{
		//Accès total  &&  Pas l'user courant  &&  Pas le dernier "generalAdmin"
		return ($this->editRight()  &&  $this->_id!=Ctrl::$curUser->_id  &&  ($this->isGeneralAdmin()==false || Db::getVal("SELECT count(*) FROM ap_user WHERE generalAdmin=1")>=2));
	}

	/********************************************************************************************************
	 * VERIF LA VALIDITE D'UNE INVITATION A CONFIRMER
	 ********************************************************************************************************/
	public static function confirmInvitation()
	{
		if(Req::isParam(["_idInvitation","mail","newPassword"])){
			$invitation=Db::getLine("SELECT * FROM ap_invitation WHERE _idInvitation=".Db::param("_idInvitation")." AND mail=".Db::param("mail"));	//Récupère l'invitation
			if(empty($invitation))  				{Ctrl::notify("USER_exired_idInvitation");}														//Invitation expiré
			elseif(MdlUser::usersQuotaOk()==false)  {Ctrl::notify("USER_quotaExceeded");}															//Quota d'users atteint
			else									{return $invitation;}																			//Renvoie l'invitation
		}
		return false;																																//Sinon renvoie false
	}

	/********************************************************************************************************
	 * DROIT DE DESAFFECTATION DE L'ESPACE
	 ********************************************************************************************************/
	public function deleteFromCurSpaceRight()
	{
		return (Ctrl::$curUser->isSpaceAdmin() && Ctrl::$curSpace->allUsersAffected()==false);
	}

	/********************************************************************************************************
	 * LE DROIT "ADMIN GENERAL" PEUT ÊTRE ÉDITÉ PAR L'USER COURANT?
	 ********************************************************************************************************/
	public function editAdminGeneralRight()
	{
		return (Ctrl::$curUser->isGeneralAdmin() && Ctrl::$curUser->_id!=$this->_id);
	}

	/********************************************************************************************************
	 * VERIF SI L'USER COURANT PEUT ENVOYER DES INVITATIONS
	********************************************************************************************/
	public function sendInvitationRight($objSpace=null)
	{
		if($objSpace==null)	{$objSpace=Ctrl::$curSpace;}
		return (Tool::mailEnabled() && ($this->isSpaceAdmin() || (!empty($objSpace->usersInvitation) && $this->isUser())));
	}

	/********************************************************************************************************
	 * DOUBLE AUTHENTIFICATION PAR EMAIL ACTIVÉE
	 ********************************************************************************************************/
	public function dblAuthEnabled()
	{
		return ($this->dblAuthAvailable() && !empty($this->dblAuthEnabled));
	}

	/********************************************************************************************************
	 * DOUBLE AUTHENTIFICATION PAR EMAIL DISPONIBLE (USER AVEC UN LOGIN MAIL)
	 ********************************************************************************************************/
	public function dblAuthAvailable()
	{
		return Txt::isMail($this->login);
	}

	/********************************************************************************************************
	 * VERIF SI LE MESSENGER EST ACTIVÉ POUR L'USER COURANT (Cf. "actionUserEditMessenger()")
	 ********************************************************************************************************/
	public function messengerEnabled()
	{
		if(empty($_SESSION["curUserMessengerEnabled"]))
			{$_SESSION["curUserMessengerEnabled"]=(self::agoraMessengerEnabled() && Db::getVal("SELECT count(*) FROM ap_userMessenger WHERE _idUserMessenger=".$this->_id)>0);}
		return $_SESSION["curUserMessengerEnabled"];
	}

	/********************************************************************************************************
	 * VERIF SI LE MESSENGER EST ACTIVÉ DANS LE PARAM. GENERAL ET QUE L'USER N'EST PAS UN GUEST
	 ********************************************************************************************************/
	public static function agoraMessengerEnabled()
	{
		return (!empty(Ctrl::$agora->messengerDisplay) && Ctrl::$curUser->isUser());
	}

	/********************************************************************************************************
	 * SURCHARGE : SELECTIONNE LES USERS DE TOUT LE SITE OU LES USERS DE L'ESPACE COURANT
	 ********************************************************************************************************/
	public static function sqlDisplay($containerObj=null, $keyId=null)
	{
		return ($_SESSION["displayUsers"]=="all")  ?  "1"  :  "_id IN (".Ctrl::$curSpace->getUsers("idsSql").")";
	}

	/********************************************************************************************************
	 * ESPACES AUXQUELS EST AFFECTÉ L'UTILISATEUR
	 * Retourne un tableau "objects" ou "ids"
	 ********************************************************************************************************/
	public function spaceList($return="objects")
	{
		if($this->_userSpaces===null){
			if($this->isGeneralAdmin())	{$sqlQuery="SELECT * FROM ap_space ORDER BY `name` ASC";}//Admin général : tous les espaces
			elseif($this->isUser())		{$sqlQuery="SELECT DISTINCT T1.* FROM ap_space T1 LEFT JOIN ap_joinSpaceUser T2 ON T1._id=T2._idSpace WHERE T2._idUser=".$this->_id." OR T2.allUsers=1 ORDER BY `name` ASC";}//User lambda : espaces affectés
			else						{$sqlQuery="SELECT * FROM ap_space WHERE public=1 ORDER BY `name` ASC";}//Guest : espaces publics
			$this->_userSpaces=Db::getObjTab("space",$sqlQuery);
		}
		// Retourne un tableau d'objets
		if($return=="objects")  {return $this->_userSpaces;}
		// Retourne un tableau d'identifiants
		else{
			$tabIds=[];
			foreach($this->_userSpaces as $objSpace)  {$tabIds[]=$objSpace->_id;}
			return $tabIds;
		}
	}

	/********************************************************************************************************
	 * SURCHARGE : SUPPRIME UN USER DÉFINITIVEMENT (ADMIN GÉNÉRAL UNIQUEMENT!)
	 ********************************************************************************************************/
	public function delete()
	{
		if($this->deleteRight()){
			////	Supprime l'image de profile
			if($this->isProfileImg())  {unlink($this->pathProfileImg());}
			////	Suppression des tables de jointures et tables annexes
			Db::query("DELETE FROM ap_joinSpaceUser			WHERE _idUser=".$this->_id);
			Db::query("DELETE FROM ap_objectTarget			WHERE target=".Db::format("U".$this->_id));
			Db::query("DELETE FROM ap_userLivecouter		WHERE _idUser=".$this->_id);
			Db::query("DELETE FROM ap_userMessenger			WHERE _idUserMessenger=".$this->_id." OR _idUser=".$this->_id);
			Db::query("DELETE FROM ap_userMessengerMessage	WHERE _idUser=".$this->_id);
			Db::query("DELETE FROM ap_userPreference		WHERE _idUser=".$this->_id);
			Db::query("DELETE FROM ap_objectLike			WHERE _idUser=".$this->_id);
			Db::query("UPDATE ap_userGroup					SET _idUsers=REPLACE(_idUsers,'@@".$this->_id."@@','')");
			////	Suppr l'agenda perso
			$objCalendar=Ctrl::getObj("calendar", Db::getLine("SELECT * FROM ap_calendar WHERE type='user' AND _idUser=".$this->_id));
			$objCalendar::$adminDeleteRight=true;//Suppression de l'agenda perso par l'admin : cf deleteRight() du MdlCalendar
			$objCalendar->delete();
			////	Suppression finale de l'user
			parent::delete();
		}
	}

	/********************************************************************************************************
	 * SURCHARGE : DÉSAFFECTE/SUPPRIME UN USER D'UN ESPACE (ADMIN D'ESPACE UNIQUEMENT!)
	 ********************************************************************************************************/
	public function deleteFromCurSpace($_idSpace)
	{
		if(Ctrl::$curUser->isSpaceAdmin()){
			Db::query("DELETE FROM ap_joinSpaceUser WHERE _idUser=".$this->_id." AND _idSpace=".(int)$_idSpace);
			if(Db::getVal("SELECT count(*) FROM ap_joinSpaceUser WHERE _idSpace=".(int)$_idSpace." AND allUsers=1")>0)  {Ctrl::notify("USER_allUsersOnSpace");}
		}
	}

	/********************************************************************************************************
	 *  USERS QUE L'USER COURANT PEUT VOIR SUR L'ENSEMBLE DE SES ESPACES
	 ********************************************************************************************************/
	public function usersVisibles($mailFilter=false)
	{
		////	Cache : Récupère les users des espaces auquels on a accès
		if($this->_usersVisibles===null){
			$idsSql=null;
			foreach($this->spaceList() as $objSpace)  {$idsSql.=",".$objSpace->getUsers("idsSql");}
			$this->_usersVisibles=Db::getObjTab("user", "SELECT * FROM ap_user WHERE _id IN (".trim($idsSql,",").") ORDER BY `".Txt::clean(Ctrl::$agora->personsSort)."`");
		}
		////	Enlève l'user courant  ||  Uniquement les users avec mail ("mailFilter")
		$usersVisibles=$this->_usersVisibles;
		if($mailFilter==false)  {unset($usersVisibles[Ctrl::$curUser->_id]);}
		else{
			foreach($usersVisibles as $tmpUser){
				if(empty($tmpUser->mail))  {unset($usersVisibles[$tmpUser->_id]);}
			}
		}
		return $usersVisibles;
	}

	/*********************************************************************************************************
	 * VERIFIE SI LE LOGIN EXISTE DÉJÀ CHEZ UN USER (OU CHEZ UN AUTRE USER, SI ON MODIFIE LE LOGIN D'UN USER)
	 *********************************************************************************************************/
	public static function loginExists($login, $_idUserIgnore=null)
	{
		$sql_idUserIgnore=(!empty($_idUserIgnore))  ?  "AND _id!=".(int)$_idUserIgnore  :  null;
		return (!empty($login)  &&  Db::getVal("SELECT count(*) FROM ap_user WHERE (login=".Db::format($login)." OR mail=".Db::format($login).") ".$sql_idUserIgnore)>0);
	}

	/********************************************************************************************************
	 * NOMBRE D'UTILISATEURS MAXI DÉJÀ ATTEINT?
	 ********************************************************************************************************/
	public static function usersQuotaOk($notify=true)
	{
		//Quota Ok ...sinon on ajoute une notif?
		if(self::usersQuotaRemaining()>0)  {return true;}
		else{
			if($notify==true){
				$msgUgrade=(Req::isHost()) ? Host::notifUpgradeUsers() : null;//Propose l'upgrade?
				Ctrl::notify(Txt::trad("NOTIF_usersNb")." ".limite_nb_users.$msgUgrade);
			}
			return false;
		}
	}

	/********************************************************************************************************
	 * NOMBRE D'UTILISATEURS RESTANT
	 ********************************************************************************************************/
	public static function usersQuotaRemaining()
	{
		if(defined("limite_nb_users"))
			{return (int)(limite_nb_users - Db::getVal("SELECT count(*) FROM ap_user"));}
	}

	/********************************************************************************************************
	 * SURCHARGE : AJOUT/MODIF D'UTILISATEUR
	 ********************************************************************************************************/
	public function editRecord($sqlFields, $login=null, $clearPassword=null, $spaceId=null)
	{
		if($this->isNew() && static::usersQuotaOk()==false)  {return false;}													//Controles le quota d'users atteint
		if(self::loginExists($login,$this->_id)){																				//Controle si le login existe déjà
			Ctrl::notify(Txt::trad("USER_loginExists")." : ".$login);															//Notif "Le login existe déjà"
			return false;
		}	
		$sqlFields=trim(trim($sqlFields),",");																					//Prépare la requete
		$sqlFields.=", `login`=".Db::format($login);																			//Ajoute le login
		if(!empty($clearPassword))  {$sqlFields.=", `password`=".Db::format(password_hash($clearPassword,PASSWORD_DEFAULT));}	//Ajoute le password
		$isNew=$this->isNew();																									//Nouvel objet : avant editRecord() et le nouvel _id
		$reloadedObj=parent::editRecord($sqlFields);																			//Enregistre les champs  &&  Reload l'user
		if($isNew==true){																										//Nouvel User -> paramétrage de base :
			Db::query("INSERT INTO ap_userMessenger SET _idUserMessenger=".$reloadedObj->_id.", allUsers=1");					//Affecte l'user à tout le monde sur le messenger
			$newCalendar=Ctrl::getObj("calendar", 0);																			//Créé l'agenda de l'user (même s'il est désactivé dans le profil utilisateur)
			$newCalendar=$newCalendar->editRecord("type='user'");																//Enregistre l'agenda du utilisateur ('dateCrea' et '_idUser' : ajoutés automatiquement)
			$newCalendar->editRecord("_idUser=".$reloadedObj->_id);																//Modif _idUser pour qu'il corresponde au nouvel utilisateur, et non l'user courant
			if(!empty($spaceId)){																								//Affecte l'user à un Espace
				$tmpSpace=Ctrl::getObj("space",$spaceId);
				if($tmpSpace->allUsersAffected()==false)  {Db::query("INSERT INTO ap_joinSpaceUser SET _idSpace=".(int)$spaceId.", _idUser=".$reloadedObj->_id.", accessRight=1");}
			}
		}
		return $reloadedObj;
	}

	/********************************************************************************************************
	 * CREATION D'USER : ENVOI DES CREDENTIALS PAR EMAIL (LOGIN/PASS)
	 ********************************************************************************************************/
	public function createCredentialsMail($clearPassword, $hidePassword=false)
	{
		//// Récupère l'email (login en priorité)
		$mailTo=(Txt::isMail($this->login))  ?  $this->login  :  $this->mail;
		//// Email non spécifié / Envoi du mail de reset de password
		if(Txt::isMail($mailTo)==false)  {Ctrl::notify("email not specified");}
		else{
			$passwordLabel=($hidePassword==true)  ?  substr_replace($clearPassword,'******',-6)  :  $clearPassword;			//Password avec les 6 derniers caractères masqués
			$connectUrl=Req::curUrl()."/index.php?login=".$this->login;														//Url vers l'espace
			$mailSubject=Txt::trad("USER_mailNotifObject").' '.ucfirst(Ctrl::$agora->name);									//"Bienvenue sur Mon-espace"
			$mailMessage=Txt::trad("USER_mailNotifContent").' <i>'.Ctrl::$agora->name.' - '.Req::curUrl(false).'</i>'.		//"Votre compte utilisateur vient d'être créé sur 'Mon espace - www.mon-espace.net'"
						 '<br><br><a href="'.$connectUrl.'" target="_blank">'.Txt::trad("USER_mailNotifContent2").'</a> :'.	//"Connectez-vous ici avec les coordonnées suivantes"
						 '<br><br>'.Txt::trad("mailLlogin").' : <b>'.$this->login.'</b>'.									//"Email / Identifiant de connexion"
						 '<br>'.Txt::trad("passwordByDefault")." : <b>".$passwordLabel.'</b>'.								//"Mot de passe par défaut"
						 '<br><br>'.Txt::trad("USER_mailNotifContent3");													//"Pensez à conserver cet email dans vos archives"
			return Tool::sendMail($mailTo, $mailSubject, $mailMessage);
		}
	}

	/********************************************************************************************************
	 * RESET DE PASSWORD : CREE UN TOKEN
	 ********************************************************************************************************/
	public function passwordResetIdCreate()
	{
		$this->passwordResetId=Txt::randomId();																			//Créé un nouveau Token
		Db::query("UPDATE ap_user SET passwordResetId=".Db::format($this->passwordResetId)." WHERE _id=".$this->_id);	//Enregistre le token en BDD
		return $this->passwordResetId;																					//Renvoie le passwordResetId
	}

	/********************************************************************************************************
	 * RESET DE PASSWORD : VERIF LE TOKEN
	 ********************************************************************************************************/
	public function passwordResetIdVerif()
	{
		return Req::param("passwordResetId")==$this->passwordResetId;
	}

	/********************************************************************************************************
	 * RESET DE PASSWORD : ENVOI UN EMAIL AVEC UN NOUVEAU TOKEN
	 ********************************************************************************************************/
	public function passwordResetSendMail()
	{
		////	Envoie l'email (champ login ou mail)
		$mailTo=(Txt::isMail($this->login))  ?  $this->login  :  $this->mail;
		if(Txt::isMail($mailTo)){
			$passwordResetUrl=Req::curUrl()."/index.php?ctrl=offline&passwordResetMail=".urlencode($mailTo)."&passwordResetId=".$this->passwordResetIdCreate();
			$mailSubject=Txt::trad("passwordResetMailTitle");
			$mailMessage=Txt::trad("MAIL_hello").',<br><br>'.
					 	 '<b>'.Txt::trad("passwordResetMailPassword").' <a href="'.$passwordResetUrl.'" target="_blank">'.Txt::trad("passwordResetMailPassword2").'</a></b>'.
					 	 '<br><br>'.Txt::trad("passwordResetMailLoginRemind").' : <i>'.$this->login.'</i>';
			Tool::sendMail($mailTo, $mailSubject, $mailMessage, ["noNotify"]);//noNotify : cf envoi multiple via actionPasswordResetUsers()
		}
		////	Aucun compte pour cet email
		else {Ctrl::notify("passwordResetMailNotRegistered");}
	}

	/********************************************************************************************************
	 * RESET DE PASSWORD : ENREGISTRE LE NOUVEAU PASSWORD
	 ********************************************************************************************************/
	public function passwordResetRecord()
	{
		$newPassword=Req::param("newPassword");
		if($this->passwordResetIdVerif()===true && !empty($newPassword)){
			$passwordHash=password_hash($newPassword,PASSWORD_DEFAULT);
			Db::query("UPDATE ".MdlUser::dbTable." SET `password`=".Db::format($passwordHash)." WHERE `_id`=".(int)$this->_id);
			Ctrl::notify("modifRecorded","success");
		}
	}

	/********************************************************************************************************
	 * SURCHARGE : MENU CONTEXTUEL
	 ********************************************************************************************************/
	public function contextMenu($options=null)
	{
		////	Pas proprio du compte utilisateur et pas admin d'espace : retourne "false"
		if($this->isAutor()==false && Ctrl::$curUser->isSpaceAdmin()==false)
			{return false;}
		////	"Visibilité sur la messagerie"
		if($this->editRight()){
			$options["objOptions"][]=[
				"actionJs"=>"lightboxOpen('index.php?ctrl=user&action=userEditMessenger&typeId=".$this->typeId."')",
				"iconSrc"=>"chat.svg",
				"label"=>Txt::trad("USER_livecounterVisibility")
			];
		}
		////	"Retirer l'utilisateur de l'espace courant ?"
		if($this->deleteFromCurSpaceRight()){
			$options["objOptions"][]=[
				"actionJs"=>"confirmRedir('index.php?ctrl=user&action=deleteFromCurSpace&objectsTypeId[".static::objectType."]=".$this->_id."', '".Txt::trad("USER_deleteFromCurSpaceConfirm",true)."');",
				"iconSrc"=>"remove.svg",
				"label"=>Txt::trad("USER_deleteFromCurSpace").' <i>'.Ctrl::$curSpace->getLabel().'</i>'
			];
		}
		////	Espaces de l'utilisateur
		if(Ctrl::$curUser->isGeneralAdmin()){
			if(count($this->spaceList())==0)  {$spaceList=Txt::trad("USER_spaceNoAffectation");}
			else{
				$spaceList=Txt::trad("USER_spaceList").' : ';
				foreach($this->spaceList() as $tmpSpace)  {$spaceList.='<br>- '.$tmpSpace->name;}
			}
			$options["objOptions"][]=[
				"iconSrc"=>"space.svg",
				"label"=>$spaceList
			];
		}
		////	Exporter au format vCard
		$options["objOptions"][]=[
			"actionJs"=>"redir('index.php?ctrl=user&action=ExportVcard&typeId=".$this->typeId."');",
			"iconSrc"=>"contact.svg",
			"label"=>Txt::trad("export_vcard"),
		];
		////	"Modifier le profil utilisateur"  et  "Supprimer définitivement"
		$options["editLabel"]=Txt::trad("USER_profilEdit");
		$options["deleteLabel"]=Txt::trad("USER_deleteDefinitely");
		////	Menu parent
		return parent::contextMenu($options);
	}

	/********************************************************************************************************
	 * MENU DE SELECTION D'USERS ET DE GROUPES D'USERS SUR L'ESPACE COURANT
	 ********************************************************************************************************/
	public static function selectUsersGroups($objSpace, $inputSelector)
	{
		$vDatas["menuId"]=uniqid();											//cf plusieurs menus (ex: calendar d'users + users notifs mail)
		$vDatas["userGroupList"]=MdlUserGroup::userGroupList($objSpace);	//Groupes d'users de l'espace
		$vDatas["inputSelector"]=$inputSelector;							//Sélecteur des inputs d'users : avec la class/id du conteneur d'input!
		return Ctrl::getVue("app/ModUser/VueSelectUserGroup.php",$vDatas);	//Affiche la vue
	}
}