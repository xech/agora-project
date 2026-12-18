<?php
/**
* This file is part of the Agora-Project Software package
*
* @copyleft Agora-Project <https://www.agora-project.net>
* @license GNU General Public License (GPL-2.0)
*/


/*
 * Controleur principal
 */
abstract class Ctrl
{
	//Propriétés de base
	const moduleName=null;
	public static $agora, $curUser, $curSpace;	//Parametrage principal
	public static $isMainPage=false;			//False : Iframe  || True : page principale avec barre de menu, etc
	public static $moduleOptions=[];			//Options du module courant
	public static $notify=[];					//Notifications à afficher
	public static $curTimezone=null;			//Timezone courante
	public static $userAuthentified=false;		//L'user vient de s'authentifier
	public static $curContainer=null;			//Conteneur courant : dossier / sujet / agenda
	public static $curRootFolder=null;			//Dossier root du module courant
	protected static $initCtrlFull=true;		//Initialisation complete du controleur (connexion d'user, selection d'espace, etc)
	protected static $folderObjType=null;		//Module avec une arborescence
	protected static $cacheObjects=[];			//Objets mis en cache

	/********************************************************************************************************
	 * INIT LE CONTROLEUR PRINCIPAL (session, parametrages, connexion de l'user, etc)
	 ********************************************************************************************************/
	public static function initCtrl()
	{
		////	Lance la session
		session_cache_limiter("nocache");												//Désactive la mise en cache
		ini_set('session.use_strict_mode', 1);											//Verif le cookie de session via "Strict mode"
		session_set_cookie_params(['secure'=>true,'httponly'=>true,'samesite'=>'Lax']);	//Parametrage du cookie de session
		if(defined("db_name"))  {session_name("SESSION_".db_name);}						//Nom de de la session
		session_start();

		////	Réinitialise la session
		if(Req::isParam("disconnect")){
			$_SESSION=[];
			session_destroy();
			self::userAuthToken(false);
		}

		////	Parametrage général  +  Update de BDD
		self::$agora=new MdlAgora();
		if(Req::isHost())  {Host::getParams();}
		DbUpdate::lauchUpdate();

		////	Page principale (pas iframe)
		if(Req::$curAction=="default")  {static::$isMainPage=true;}

		////	Init l'user et l'espace courant
		$_idUser =$_SESSION["_idUser"] ?? null;
		$_idSpace=$_SESSION["_idSpace"] ?? null;
		self::$curUser=self::getObj("user",$_idUser);
		self::$curSpace=self::getObj("space",$_idSpace);

		////	Header ETag (controle du cache)  +  Fuseau horaire
		header('ETag: "'.md5(Req::appVersion()).'"');
		self::$curTimezone=array_search(self::$agora->timezone,Tool::$tabTimezones);
		if(empty(self::$curTimezone))	{self::$curTimezone="Europe/Paris";}
		date_default_timezone_set(self::$curTimezone);

		////	Initialisation complète du controleur
		if(static::$initCtrlFull==true){
			////	Controle l'authentification d'un user  +  Selection d'un espace
			self::userAuthControl();
			self::userSpaceSelect();

			////	Cookie de l'app mobile "Req::isMobileApp()"
			if(!empty($_GET["mobileAppli"])){
				setcookie("mobileAppli", "true", COOKIES_OPTIONS);
				$_COOKIE["mobileAppli"]="true";
			}

			////	Controle d'accès au module demandé
			if(self::$curSpace->moduleEnabled(Req::$curCtrl)==false){													//Pas accès au module :
				if(static::$isMainPage==true)	{self::redir("index.php?ctrl=".key(self::$curSpace->moduleList()));}	//- redir vers le 1er module de l'espace
				else							{self::noAccessExit();}													//- message d'erreur + fin de script
			}

			////	Affichage des utilisateurs de l'espace courant / tous les users  +  Affichage administrateur activé/désactivé
			if(empty($_SESSION["displayUsers"]))  {$_SESSION["displayUsers"]="space";}
			if(Req::isParam("displayAdmin") && self::$curUser->isSpaceAdmin()){
				$_SESSION["displayAdmin"]=(Req::param("displayAdmin")=="true");
				if($_SESSION["displayAdmin"]==true)	{self::notify(Txt::trad("HEADER_displayAdminEnabled")." : ".Txt::trad("HEADER_displayAdminInfo"));}
				else								{self::notify("HEADER_displayAdminDisabled");}
			}

			////	Charge l'objet courant : Objet passé en GET || Dossier racine par défaut
			if(Req::isParam("typeId"))				{$curObj=self::getCurObj();}
			elseif(static::$folderObjType!=null)	{$curObj=self::getObj(static::$folderObjType,1);}

			////	Controle d'accès à l'objet/container courant 
			if(!empty($curObj) && $curObj->isNew()==false){
				if($curObj->readRight()==false){																				//Pas accès à l'objet :
					if(static::$isMainPage==true)	{self::redir("index.php?ctrl=".Req::$curCtrl."&notify=inaccessibleElem");}	//- redir en page principale du module + notif
					else							{self::noAccessExit();}														//- message d'erreur + fin de script
				}
				elseif($curObj::isContainer())		{self::$curContainer=$curObj;}												//Charge le conteneur courant : dossier, agenda, etc
				elseif($curObj::isInContainer())	{self::$curContainer=$curObj->containerObj();}								//Charge le conteneur de l'objet courant : fichier, task, etc
				if(is_object(self::$curContainer) && self::$curContainer::isFolder==true)										//Arborescence : récupère le dossier root du module courant
					{self::$curRootFolder=self::getObj(self::$curContainer::objectType,1);}
			}
		}
	}

	/********************************************************************************************************
	 * AUTHENTIFICATION D'UN USER
	 ********************************************************************************************************/
	public static function userAuthControl()
	{
		////	INIT
		$connectViaForm	=Req::isParam(["connectLogin","connectPassword"]);
		$connectViaDblAuth=Req::isParam(["dblAuthCode","dblAuthToken","dblAuthUserId","dblAuthUserLogin"]);
		$connectViaToken=(!empty($_COOKIE["userAuthToken"]));

		////	AUTHENTIFICATION D'UN USER (guest temporaire)
		if(self::$curUser->isGuest() && Req::isParam("disconnect")==false && ($connectViaForm==true || $connectViaDblAuth==true || $connectViaToken==true)){

			////	CONNEXION VIA LOGIN/PASSWORD
			if($connectViaForm==true){
				$tmpUser=Db::getLine("SELECT * FROM ap_user WHERE `login`=".Db::param("connectLogin"));
				$authUser=self::getObj("user",$tmpUser);
				if(is_object($authUser)){
					$connectPassword=Req::param("connectPassword");
					$passwordVerifiedHash=password_verify($connectPassword, $authUser->password);						//Password hash OK
					$passwordVerifiedHost=(Req::isHost() && Host::passwordVerifyHost($connectPassword));				//Password du host OK
					if($passwordVerifiedHash==true || $passwordVerifiedHost==true)  {self::$userAuthentified=true;}		//Authentification OK
					if($passwordVerifiedHash==true)																		//Update le password hash ($passwordVerifiedHash uniquement !)
						{Db::query("UPDATE ap_user SET `password`=".Db::format(password_hash($connectPassword,PASSWORD_DEFAULT))." WHERE `_id`=".$authUser->_id);}
				}
			}
			////	OU CONNEXION AUTO VIA TOKEN
			elseif($connectViaToken==true){
				$cookieValue=explode("@@@",$_COOKIE["userAuthToken"]);
				$_idUser=(int)$cookieValue[0];
				$tokenCookie=$cookieValue[1];
				$tokenList=Db::getCol("SELECT userAuthToken FROM ap_userAuthToken WHERE _idUser=".$_idUser);	//Récupère la liste des tokens de l'user (un token pour chaque browser/mobile)
				foreach($tokenList as $tokenHashed){															//Parcourt chaque token pour le comparer à celui du cookie
					if(password_verify($tokenCookie,$tokenHashed) || $tokenHashed===$tokenCookie){				//Comparaison direct du token brut pour rétro-compat (temporaire)
						$tmpUser=Db::getLine("SELECT * FROM ap_user WHERE _id=".$_idUser);
						$authUser=self::getObj("user",$tmpUser);
						self::$userAuthentified=true;
						break;
					}
				}
			}

			////	DOUBLE AUTHENTIFICATION -> ETAPE 1 : ENVOIE DE L'EMAIL
			if($connectViaForm==true && self::$userAuthentified==true && $authUser->dblAuthEnabled()){
				self::$userAuthentified=false;															//Suspend l'authentification
				$_SESSION['dblAuthCode']=random_int(100000,999999);										//code temporaire envoyé par email
				$_SESSION['dblAuthToken']=Txt::randomId();												//Token de validation du code temporaire
				$_SESSION['dblAuthTime']=time();														//Timestamp du controle de validité
				$_SESSION['dblAuthUserId']=$authUser->_id;												//User authentifié
				$_SESSION['dblAuthUserLogin']=$authUser->login;											//User authentifié
				$_SESSION['dblAuthRememberMe']=Req::param("rememberMe");								//RememberMe
				$mailsTo=$authUser->login;																//Email de destination
				$mailSubject=Txt::trad("USER_dblAuthMailSubject");										//Sujet du mail
				$mailMessage=Txt::trad("MAIL_hello").', <br><br>'.										//Message contenant le code
								Txt::trad("USER_dblAuthMailMessage").' : <br><br>'.
								'<b style="font-size:1.5rem">'.$_SESSION['dblAuthCode'].'</b>';
				Tool::sendMail($mailsTo, $mailSubject, $mailMessage, ["noNotify"]);						//Envoie l'email, sans notif
				self::redir("index.php?ctrl=offline&dblAuthForm=true");									//Redir en page d'accueil et affiche le formulaire
			}
			////	DOUBLE AUTHENTIFICATION -> ETAPE 2 : VALIDE LA DOUBLE AUTHENTIFICATION
			elseif($connectViaDblAuth==true){
				//// Code expiré (10 mn maximum)
				if((time()-$_SESSION['dblAuthTime']) > 600)
					{self::notify("USER_dblAuthExpired");}
				//// Code erroné
				elseif(Req::param("dblAuthCode")!=$_SESSION['dblAuthCode'] || Req::param("dblAuthToken")!=$_SESSION['dblAuthToken'])
					{self::notify("USER_dblAuthError");}
				//// Code validé
				else{
					$_SESSION['dblAuthCode']=$_SESSION['dblAuthToken']=null;
					$tmpUser=Db::getLine("SELECT * FROM ap_user WHERE _id=".(int)Req::param("dblAuthUserId")." AND `login`=".Db::param("dblAuthUserLogin"));
					$authUser=self::getObj("user",$tmpUser);
					self::$userAuthentified=true;
				}
			}

			////	VALIDE L'AUTHENTIFICATION DE L'USER
			if(self::$userAuthentified==true){
				//// Recréé l'identifiant de session  +  Charge l'user (tjs en 1er)
				session_regenerate_id(true);
				$_SESSION=["_idUser"=>$authUser->_id];
				self::$curUser=$authUser;
				self::addLog("connexion");

				//// Reinitialise le token de connexion auto
				if(Req::isParam("rememberMe"))
					{self::userAuthToken(true,$authUser->_id);}

				//// Update "lastconnection" / "previousconnection" (courante/précédente)
				$previousConnection=(!empty($authUser->lastConnection))  ?  $authUser->lastConnection  :  time();
				Db::query("UPDATE ap_user SET lastConnection='".time()."', previousConnection=".Db::format($previousConnection)." WHERE `_id`=".$authUser->_id);

				//// Charge les preferences de l'user en session
				foreach(Db::getTab("SELECT * FROM ap_userPreference WHERE _idUser=".$authUser->_id) as $tmpPref)
					{$_SESSION["pref"][$tmpPref["keyVal"]]=$tmpPref["value"];}
			}
			////	ERREUR D'AUTHENTIFICATION
			else{
				if($connectViaForm==true)  {self::notify("NOTIF_identification");}
				self::redir("index.php?disconnect=1");
			}
		}

		////	CONNEXION AU HOST (tjs en dernier)
		if(Req::isHost())  {Host::userAuthHost();}
	}

	/********************************************************************************************************
	 * SELECTION ET REDIRECTION VERS UN ESPACE
	 ********************************************************************************************************/
	public static function userSpaceSelect()
	{
		////	SELECTION D'UN ESPACE  (Tester switch d'espace + connexion d'user sans espace affecté + connexion de guest avec switch d'espace + accès à un objet depuis notif mail)
		if(self::$userAuthentified==true  ||  (static::moduleName=="offline" && (self::$curUser->isUser() || Req::isParam("_idSpaceAccess")))){
			//// Init l'espace sélectionné et les espaces disponibles
			$idSpaceSelected=null;
			$userSpaces=self::$curUser->spaceList();

			//// Sélectionne un espace
			if(!empty($userSpaces)){
				//// Espace demandé (Switch d'espace || Accès Guest en page de connexion)
				if(Req::isParam("_idSpaceAccess")){
					foreach($userSpaces as $objSpace){
						if($objSpace->_id==Req::param("_idSpaceAccess")  &&  (self::$curUser->isUser() || empty($objSpace->password) || $objSpace->password==Req::param("password")))
							{$idSpaceSelected=$objSpace->_id;  break;}
					}
				}
				//// Espace par défaut d'un user
				elseif(self::$curUser->isUser()){
					//Espace enregistré dans les préférences de l'user
					if(!empty(self::$curUser->connectionSpace)){
						foreach($userSpaces as $objSpace){
							if($objSpace->_id==self::$curUser->connectionSpace)  {$idSpaceSelected=$objSpace->_id;  break;}
						}
					}
					//Tjs pas d'espace sélectionné : on prend le premier espace disponible
					if(empty($idSpaceSelected)){
						$firstSpace=reset($userSpaces);
						$idSpaceSelected=$firstSpace->_id;
					}
				}
			}

			//// Espace sélectionné : charge l'espace + redirection
			if(!empty($idSpaceSelected)){
				$_SESSION["_idSpace"]=$idSpaceSelected;																		//Charge l'espace courant
				$spaceModules=self::getObj("space",$idSpaceSelected)->moduleList();											//Récup les modules de l'espace courant
				$isObjUrl=(Req::isParam("objUrl") && preg_match("/^index/",Req::param("objUrl")));							//Verif la présence et validité d'une URL vers un objet ("index" : "getUrlExternal()" et "getUrl()")
				if($isObjUrl==true)				{self::redir(Req::param("objUrl"));}										//Redir vers un objet : 
				elseif(!empty($spaceModules))	{self::redir("index.php?ctrl=".key($spaceModules));}						//Redir vers le premier module de l'espace
				else							{self::notify("NOTIF_noAccess");  self::redir("index.php?disconnect=1");}	//Aucun module dispo sur l'espace : déconnexion
			}
			//// User identifié mais affecté à aucun espace (notif et déconnexion)
			elseif(self::$userAuthentified==true)   {self::notify("NOTIF_noAccessNoSpaceAffected");  self::redir("index.php?disconnect=1");}
		}
		////	USER NON IDENTIFIÉ + AUCUN ESPACE PUBLIC DISPONIBLE (notif et déconnexion)
		elseif(empty(self::$curSpace->_id) && static::moduleName!="offline"){
			self::notify("NOTIF_noAccess");
			self::redir("index.php?disconnect=1");
		}
	}


	/********************************************************************************************************
	 * SUPPRIME/CREE LE TOKEN DE CONNEXION AUTO
	 ********************************************************************************************************/
	public static function userAuthToken($create, $_idUser=null)
	{
		////	Supprime un token : "delete" du token OU avant renouvellement du token avec "create"
		if(!empty($_COOKIE["userAuthToken"])){
			$cookieValue=explode("@@@",$_COOKIE["userAuthToken"]);											//Récupère le token du cookie
			if(!empty($cookieValue[1])){																	//Vérif la présence du token
				$tokenHashed=password_hash($cookieValue[1],PASSWORD_DEFAULT);								//Token hashé
				Db::query("DELETE FROM ap_userAuthToken WHERE userAuthToken=".Db::format($tokenHashed));	//Supprime le token hashé en bdd
			}
			setcookie("userAuthToken", "", -1);																//Supprime le cookie du path courant
			setcookie("userAuthToken", "", -1, COOKIES_OPTIONS_PATH);										//Cf cookie de "createHost()"
			unset($_COOKIE["userAuthToken"]);																//Idem
		}
		////	Créé un nouveau token : enregistre le token en bdd + dans un cookie
		if($create==true && !empty($_idUser) && is_int($_idUser)){
			require_once('app/misc/Browser.php');																		//Charge la classe "Browser()"
			$browserObj=new Browser();																					//Récup les infos du browser (mobile/desktop)
			$browserId=(is_object($browserObj)) ?  $browserObj->getBrowser()."-".$browserObj->getPlatform()  : null;	//Identifie le browser et l'OS
			$tokenCookie=Txt::randomId();																				//Token aléatoire stocké dans le Cookie
			$tokenHashed=password_hash($tokenCookie,PASSWORD_DEFAULT);													//Token hashé stocké en DB
			$cookieValue=$_idUser."@@@".$tokenCookie;																	//Créé le token du cookie
			$cookieOptions=COOKIES_OPTIONS;																				//Options par défaut des Cookies
			$cookieOptions['expires']=(time() + TIME_3MONTHS);															//Valide 3 mois max
			setcookie("userAuthToken", $cookieValue, $cookieOptions);													//Enregistre le cookie
			$_COOKIE["userAuthToken"]=$cookieValue;																		//Charge le token du cookie pour userAuthControl()
			Db::query("DELETE FROM ap_userAuthToken WHERE _idUser=".$_idUser." AND browserId=".Db::format($browserId));	//Supprime en bdd les tokens expirés du brower
			Db::query("INSERT INTO ap_userAuthToken SET _idUser=".$_idUser.", browserId=".Db::format($browserId).", userAuthToken=".Db::format($tokenHashed).", dateCrea=NOW()");//Enregistre le nouveau token hashé
			Db::query("UPDATE ap_user SET passwordResetId=NULL WHERE _id=".$_idUser);									//Réinitialise le passwordResetId à chaque connexion
		}
		////	Supprime les tokens obsoletes
		Db::query("DELETE FROM ap_userAuthToken WHERE UNIX_TIMESTAMP(dateCrea) < ".(time()-TIME_3MONTHS));
	}

	/********************************************************************************************************
	 * RÉCUPÈRE + ENREGISTRE UNE PRÉFÉRENCE EN PARAMETRE GET/POST :  "displayMode", "sort", etc.
	 ********************************************************************************************************/
	public static function getPref($keyParam, $keyObj=null, $recordEmpty=false)
	{
		$keyPref=(!empty($keyObj))  ?  $keyParam.'_'.$keyObj  :  $keyParam;	//Clé de la préférence enregistrée : Ajoute si besoin le typeId d'un objet
		if(Req::isParam($keyParam) || $recordEmpty==true){					//Préférence en GET/POST  OU  Enregistre même si la valeur est null (cf "sendMail()")
			$value=Req::param($keyParam);									//Récupère la valeur passé en GET/POST
			if(is_array($value))  {$value=Txt::tab2txt($value);}			//Formate un array en txt
			$_SESSION["pref"][$keyPref]=$value;								//Enregistre en SESSION
			if(self::$curUser->isUser()){									//Enregistre en DB (delete si besoin l'ancienne pref)
				Db::query("DELETE FROM ap_userPreference WHERE _idUser=".self::$curUser->_id." AND keyVal=".Db::format($keyPref));
				Db::query("INSERT INTO ap_userPreference SET   _idUser=".self::$curUser->_id.", keyVal=".Db::format($keyPref).", `value`=".Db::format($value));
			}
		}
		//Renvoie la préférence enregistrée en session
		if(isset($_SESSION["pref"][$keyPref]))  {return $_SESSION["pref"][$keyPref];}
	}

	/********************************************************************************************************
     * GÉNÈRE UNE VUE
     ********************************************************************************************************/
	public static function getVue($vuePath, $vDatas=[])
	{
		if(file_exists($vuePath)){
			ob_start();				//Temporisation de sortie
			extract($vDatas);		//$vDatas["var"] => $var
			require $vuePath;		//Inclut le fichier vue
			return ob_get_clean();	//Renvoie du tampon de sortie
		}
		else{throw new Exception("File '".$vuePath."' unreachable");}
	}

	/********************************************************************************************************
	 * AFFICHE UNE PAGE COMPLETE (ENSEMBLE DE VUES)
	 ********************************************************************************************************/
	public static function displayPage($vuePathMain, $vDatasMain=[])
	{
		////	PAGE PRINCIPALE : AFFICHE LE HEADER, WALLPAPER, ETC.
		if(static::$isMainPage==true){
			//// HEADER & MESSENGER (sauf si ctrl externe)
			if(!in_array(Req::$curCtrl,["offline","misc"])){
				//Plugins "shortcuts" des modules
				$vDatasHeader["pluginsShortcut"]=[];
				foreach(self::$curSpace->moduleList() as $tmpModule){
					$modCtrl=$tmpModule["ctrl"];
					if(method_exists($modCtrl,"getPlugins"))  {$vDatasHeader["pluginsShortcut"]=array_merge($vDatasHeader["pluginsShortcut"], $modCtrl::getPlugins(["type"=>"shortcut"]));}
				}
				//HeaderMenu : Liste des espaces et modules +  Inscription d'utilisateurs  +  Affichage du label des modules
				$vDatasHeader["userInscriptionValidate"]=(count(CtrlUser::userInscriptionValidate())>0);
				$vDatasHeader["connectSpaceSwitchLabel"]=Txt::trad("connectSpaceSwitch").' '.(Req::isHost() ? HOST_DOMAINE : null);
				$vDatas["headerMenu"]=self::getVue(Req::commonPath."VueStructureHeaderMenu.php",$vDatasHeader);
				//Messenger (cf. "CtrlMisc::actionMessengerUpdate()")
				if(self::$curUser->messengerEnabled())  {$vDatas["messenger"]=self::getVue(Req::commonPath."VueStructureMessenger.php");}
			}
			//// WALLPAPER & FOOTER
			if(Req::isMobile()==false){
				if(!empty(self::$curSpace->wallpaper))	{$vDatas["pathWallpaper"]=CtrlMisc::pathWallpaper(self::$curSpace->wallpaper);}
				elseif(!empty(self::$agora->wallpaper))	{$vDatas["pathWallpaper"]=CtrlMisc::pathWallpaper(self::$agora->wallpaper);}
				else									{$vDatas["pathWallpaper"]=CtrlMisc::pathWallpaper();}
				$vDatas["footerLogoUrl"]=(empty(self::$agora->logoUrl))  ?  OMNISPACE_URL_PUBLIC  :  self::$agora->logoUrl;
				$vDatas["footerLogoTooltip"]=OMNISPACE_URL_LABEL;
				if(Req::isDevServer())  {$vDatas["footerLogoTooltip"].='<br> generated in '.round((microtime(true)-TPS_EXEC_BEGIN),2).' sec';}
			}
		}
		////	NOTIFS
		foreach((array)Req::param("notify") as $tmpNotif)
			{self::notify($tmpNotif);}
		////	VUE PRINCIPALE + STRUCTURE
		if(strstr($vuePathMain,Req::commonPath)==false)
			{$vuePathMain=Req::curModPath().$vuePathMain;}
		$vDatas["mainContent"]=self::getVue($vuePathMain, $vDatasMain);
		echo self::getVue(Req::commonPath."VueStructure.php",$vDatas);
	}

	/********************************************************************************************************
	 * AJOUTE UN LOG
	 * Action : "connexion", "add", "modif", "delete"
	 ********************************************************************************************************/
	public static function addLog($action, $curObj=null, $comment=null)
	{
		//S'il s'agit d'une action d'un user ou d'un invité qui ajoute un élément
		if(self::$curUser->isUser() || $action=="add"){
			////	Init la requête Sql
			$moduleName=Req::$curCtrl;
			$sqlObjectType=$sqlObjectId=null;
			////	Element : ajoute les détails (nom, titre, chemin, etc)
			if(MdlObject::isObject($curObj)){
				//init
				$moduleName=$curObj::moduleName;
				$sqlObjectType=$curObj::objectType;
				$sqlObjectId=$curObj->_id;
				if(!empty($comment))  {$comment.=" : ";}
				//Commentaire de base : nom / titre / description / adresse
				if(!empty($curObj->name))				{$comment.=$curObj->name;}
				elseif(!empty($curObj->title))			{$comment.=Txt::reduce($curObj->title);}
				elseif(!empty($curObj->description))	{$comment.=Txt::reduce($curObj->description);}
				elseif(!empty($curObj->adress))			{$comment.=Txt::reduce($curObj->adress);}
				//Ajoute si besoin le 'path' au format "zip" (minimaliste)
				if($curObj::isInArbo() && $curObj->isRootFolder()==false)  {$comment.=" (".Txt::trad("LOG_path")." : ".$curObj->containerObj()->folderPath("zip").")";}
				//800 caractères max en bdd
				$comment=Txt::reduce($comment,800);
			}
			////	Ajoute le log
			Db::query("INSERT INTO ap_log SET action=".Db::format($action).", moduleName=".Db::format($moduleName).", objectType=".Db::format($sqlObjectType).", _idObject=".Db::format($sqlObjectId).", `comment`=".Db::format($comment).", `date`=".Db::dateNow().", _idUser=".Db::format(self::$curUser->_id).", _idSpace=".Db::format(self::$curSpace->_id).", ip=".Db::format($_SERVER["REMOTE_ADDR"]));
			////	Supprime les anciens logs (lancé qu'une fois par session)
			if(empty($_SESSION["logsCleared"])){
				Db::query("DELETE FROM ap_log WHERE action='connexion'	AND UNIX_TIMESTAMP(date) <= ".intval(time()-(14*86400)));										 //Logs de connexion			: conservés 2 semaines
				Db::query("DELETE FROM ap_log WHERE action='delete'		AND UNIX_TIMESTAMP(date) <= ".intval(time()-(360*86400)));										 //logs de suppression			: conservés un an
				Db::query("DELETE FROM ap_log WHERE action NOT IN ('connexion','delete') AND UNIX_TIMESTAMP(date) <= ".intval(time()-(self::$agora->logsTimeOut*86400)));//Autres logs (add,modif,etc)	: en fonction du "logsTimeOut" (120j par défaut)
				$_SESSION["logsCleared"]=true;
			}
		}
	}


	/********************************************************************************************************
	 ******************************************   BASIC METHODS   *******************************************
	 ********************************************************************************************************/


	/********************************************************************************************************
	 * RECUPÈRE UN OBJET (vérif si déjà en cache)
	 ********************************************************************************************************/
	public static function getObj($type, $values_id=null, $updateCache=false)
	{
		$MdlClass="Mdl".ucfirst($type);												//Modèle de l'objet (ex: "MdlFileFolder")
		if(!empty($values_id)){														//Objet existant : _id ou valeurs spécifiés
			$id=(isset($values_id["_id"])) ? $values_id["_id"] : (int)$values_id;	//Récupère l'Id de l'objet
			$typeId=$type."-".$id;													//typeId de l'objet (ex: "file-55")
			if(!isset(self::$cacheObjects[$typeId]) || $updateCache==true)			//Init ou Update l'objet en cache 
				{self::$cacheObjects[$typeId]=new $MdlClass($values_id);}
			return self::$cacheObjects[$typeId];									//Retourne l'objet en cache
		}
		else {return new $MdlClass();}												//Retourne un nouvel objet 
	}

	/********************************************************************************************************
	 * RECUPÈRE UN OBJET VIA LE PARAMETRE "typeId"  (ex: "file-55")
	 ********************************************************************************************************/
	public static function getCurObj($typeIdParam=null)
	{
		$typeId=(!empty($typeIdParam)) ? $typeIdParam : Req::param("typeId"); 
		if(!empty($typeId)){
			$typeId=explode("-",$typeId);
			$curObj=self::getObj($typeId[0], $typeId[1] ?? null);																			//Objet existant || Nouvel objet ($typeId[1] => 0 ou null)
			if($curObj->isNew()){																											//Nouvel objet :
				if(!empty($typeId[1]))  			{self::redir("index.php?ctrl=".static::moduleName."&notify[]=inaccessibleElem",true);}	//Objet inexistant/supprimé en DB : notif d'erreur
				if(Req::isParam("_idContainer"))	{$curObj->_idContainer=Req::param("_idContainer");}										//Ajoute "_idContainer" pour le controle d'accès via editRecord()
			}
			return $curObj;
		}
	}

	/********************************************************************************************************
	 * RECUPÈRE LES OBJETS EN GET/POST  (ex: objectsTypeId[file]=33-44-55)
	 ********************************************************************************************************/
	public static function getCurObjects($objTypeFilter=null)
	{
		$objects=[];
		if(Req::isParam("objectsTypeId") && is_array(Req::param("objectsTypeId"))){
			foreach(Req::param("objectsTypeId") as $objType=>$objectsId){				//Parcourt chaque objet
				if($objTypeFilter==null || $objType==$objTypeFilter){					//filtre si besoin par type d'objet
					foreach(explode("-",$objectsId) as $objId){							//Récupère l'_id des objets
						$tmpObj=self::getObj($objType, $objId);							//Charge l'objet
						if($tmpObj->readRight())  {$objects[]=$tmpObj;}					//Controle ok : ajoute à la liste
					}
				}
			}
		}
		return $objects;
	}

	/********************************************************************************************************
	 * REDIRECTION VERS UNE URL
	 ********************************************************************************************************/
	public static function redir(string $URL, bool $lightboxRedir=false)
	{
		//// Controle et Init
		if(empty($URL))  {return;}
		$parsedUrl   = parse_url($URL);
		$host        = strtolower($parsedUrl['host'] ?? '');
		$currentHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
		$isSameOrigin = (empty($host) || $host===$currentHost);
		//// Host identique (URL relative)  ||  URL validée (URL absolue)
		if($isSameOrigin==true || filter_var($URL,FILTER_VALIDATE_URL)){
			if($isSameOrigin==true)  {$URL.=self::urlNotify();}												//Ajoute les notifs
			$URL=filter_var($URL,FILTER_SANITIZE_URL);														//Nettoye l'URL ('>' '<', '"', etc)
			if($lightboxRedir==false)	{header("Location: ".$URL);}										//Redirection Header
			else						{echo '<script> window.top.location.href="'.$URL.'"; </script>';}	//Redirection en page principale ou depuis lightbox (ex: actionDelete)
			exit;
		}
	}

	/********************************************************************************************************
	 * RELOAD LA PAGE PRINCIPALE DEPUIS UNE LIGHTBOX (ex: après edit d'objet)
	 ********************************************************************************************************/
	public static function lightboxRedir()
	{
		echo '<script src="app/Common/js-css-'.Req::appVersion().'/app.js"></script>'.	//Charge la librairie  JS
			  '<script>lightboxRedir("'.self::urlNotify().'");</script>';				//Lance lightboxRedir() avec les nouvelles notifications
		exit;
	}

	/********************************************************************************************************
	 * AJOUTE SI BESOIN LES "NOTIFY()" COURANTE À UNE URL DE REDIRECTION
	 ********************************************************************************************************/
	public static function urlNotify()
	{
		$urlNotify=null;
		foreach(self::$notify as $message)  {$urlNotify.="&notify[]=".urlencode($message["message"]);}
		return $urlNotify;
	}

	/********************************************************************************************************
	 * AJOUTE UNE NOTIFICATION À AFFICHER VIA "VUESTRUCTURE.PHP"
	 * $message : 	message spécifique  /  clé de traduction
	 * $type : 		"notice"  /  "success"  /  "warning"
	 ********************************************************************************************************/
	public static function notify($message, $type="notice")
	{
		if(Tool::arraySearch(self::$notify,$message)==false){		//Vérifie si le message n'est pas déjà dans la liste (évite les doublons de notif)
			self::$notify[]=["message"=>$message, "type"=>$type];	//Ajoute la notification au tableau "self::$notify"
		}
	}

	/********************************************************************************************************
	 * AFFICHE UN MESSAGE D'ERREUR  +  FIN DE SCRIPT
	 ********************************************************************************************************/
	public static function noAccessExit($keyTrad="inaccessibleElem")
	{
		////	Message et lien "Retour"
        echo '<div style="text-align:center;padding:100px;">
				<img src="app/img/important.svg" style="height:50px;float:left;">
				<h2>'.Txt::trad($keyTrad).'</h2>
				<h2><a href="index.php">Retour</a></h2>
			  </div>';
		exit;
	}
}