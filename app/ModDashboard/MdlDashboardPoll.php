<?php
/**
* This file is part of the Agora-Project Software package
*
* @copyleft Agora-Project <https://www.agora-project.net>
* @license GNU General Public License (GPL-2.0)
*/


/*
 * MODELE DES SONDAGES
 */
class MdlDashboardPoll extends MdlObject
{
	const moduleName="dashboard";
	const objectType="dashboardPoll";
	const dbTable="ap_dashboardPoll";
	const descriptionEditor=true;
	const hasAttachedFiles=true;
	const hasExternalId=true;
	const hasNotifMail=true;
	const hasUsersLike=true;
	const hasUsersComment=true;
	protected static $_hasAccessRight=true;
	public static $requiredFields=["title"];
	public static $searchFields=["title","description"];
	public static $sortFields=["dateCrea@@desc","dateCrea@@asc","dateModif@@desc","dateModif@@asc","_idUser@@asc","_idUser@@desc","title@@asc","title@@desc","description@@asc","description@@desc"];
	//Valeurs en cache
	private $_responseList=null;
	private $_votesNbTotal=null;

	/********************************************************************************************
	 * INSTALL/UPDATE : CRÉÉ UN PREMIER SONDAGE D'EXAMPLE
	 ********************************************************************************************/
	public static function dbFirstRecord()
	{
		//Créé les enregistrements si la table est vide
		if(Db::getVal("SELECT count(*) FROM ".self::dbTable)==0){
			Db::query("INSERT INTO ap_dashboardPoll SET _id=1, title=".Db::format(Txt::trad("INSTALL_dataDashboardPoll")).", _idUser=1, toVoteWithNews=1, dateCrea=NOW()");
			Db::query("INSERT INTO ap_dashboardPollResponse (_id, _idPoll, label, `rank`) VALUES ('5bd1903d3df9u8t',1,".Db::format(Txt::trad("INSTALL_dataDashboardPollA")).",1), ('5bd1903d3e11dt5',1,".Db::format(Txt::trad("INSTALL_dataDashboardPollB")).",2), ('5bd1903d3e041p7',1,".Db::format(Txt::trad("INSTALL_dataDashboardPollC")).",3)");
			Db::query("INSERT INTO ap_objectTarget (objectType, _idObject, _idSpace, `target`, accessRight) VALUES ('dashboardPoll', 1, 1, 'spaceUsers', 1)");
		}
	}

	/**************************************************************************************************************************************************************
	 * STATIC : SONDAGES À AFFICHER
	 * $mode =>  "toVoteWithNews" = SONDAGES NON VOTÉS (AVEC LES NEWS)  ||  "votedNb" = NB DE VOTES  ||  "scroll" = SONDAGES DE L'AFFICHAGE PRINCIPAL (INFINITE SCROLL)
	 **************************************************************************************************************************************************************/
	public static function getPolls($mode, $pollsOffset=0)
	{
		////	SWITCH L'AFFICHAGE DES SONDAGES VOTÉS UNIQUEMENT
		if(empty($_SESSION["pollsVotedOnly"]) || Req::isParam("pollsVotedOnly"))
			{$_SESSION["pollsVotedOnly"]=(Req::param("pollsVotedOnly")=="true");}
		////	SELECTION DES OBJETS À AFFICHER
		$sqlDisplay=static::sqlDisplay();
		////	SELECTION FILTRE :  SONDAGES NON VOTÉS (AVEC LES NEWS)  /  SONDAGES VOTÉS UNIQUEMENT  /  NB DE VOTES
		if($mode=="toVoteWithNews"|| $_SESSION["pollsVotedOnly"]==true || $mode=="votedNb" ){
			$selector=($mode=="toVoteWithNews")  ?  "NOT IN"  :  "IN";
			$sqlDisplay.=" AND _id ".$selector." (SELECT _idPoll as _id FROM ap_dashboardPollResponseVote WHERE _idUser=".Ctrl::$curUser->_id.")";
		}
		////	SONDAGES NON VOTÉS ET AFFICHÉS AVEC LES NEWS (LES + VOTÉS/POPULAIRES EN 1ER)
		if($mode=="toVoteWithNews"){
			$sqlNbVotes="SELECT COUNT(*) FROM ap_dashboardPollResponseVote T2 WHERE T2._idPoll=T1._id";//sous-requête corrélée
			$sqlQuery="SELECT T1.*, (".$sqlNbVotes.") AS nbVotes  FROM ap_dashboardPoll T1  WHERE ".$sqlDisplay." AND toVoteWithNews IS NOT NULL  ORDER BY nbVotes DESC, dateCrea DESC  LIMIT 10 OFFSET 0";
			return Db::getObjTab(static::objectType, $sqlQuery);
		}
		////	NB DE SONDAGES DÉJÀ VOTÉS
		elseif($mode=="votedNb"){
			return Db::getVal("SELECT count(*) FROM ".static::dbTable." WHERE ".$sqlDisplay);
		}
		////	SONDAGES DE L'AFFICHAGE PRINCIPAL (INFINITE SCROLL)
		else{
			$sqlQuery="SELECT * FROM ".static::dbTable." WHERE ".$sqlDisplay." ".static::sqlSort()." LIMIT 10 OFFSET ".((int)$pollsOffset * 10);
			return Db::getObjTab(static::objectType, $sqlQuery);
		}
	}

	/********************************************************************************************************
	 * STATIC : DROIT DE CRÉER UN SONDAGE
	 ********************************************************************************************************/
	public static function addRight()
	{
		return (Ctrl::$curUser->isSpaceAdmin() || (Ctrl::$curUser->isUser() && Ctrl::$curSpace->moduleOptionEnabled(self::moduleName,"adminAddPoll")==false));
	}

	/********************************************************************************************************
	 * LISTE DES RÉPONSES D'UN SONDAGE
	 ********************************************************************************************************/
	public function getResponses($orderByNbVotes=false)
	{
		////	RÉPONSES DU SONDAGE, AVEC LE NB DE VOTES RESPECTIFS
		if($this->_responseList===null){
			$sqlNbVotes="SELECT COUNT(*) FROM ap_dashboardPollResponseVote T2 WHERE T2._idResponse=T1._id";//sous-requête corrélée
			$sqlQuery="SELECT T1.*, (".$sqlNbVotes.") AS nbVotes  FROM ap_dashboardPollResponse T1  WHERE T1._idPoll=".$this->_id."  ORDER BY `rank` ASC";
			$this->_responseList=Db::getTab($sqlQuery);
			////	REPONSE AVEC UN FICHIER : AJOUTE LE PATH
			foreach($this->_responseList as $tmpKey=>$response){
				if(!empty($response["fileName"])){
					$this->_responseList[$tmpKey]["filePath"]=$this->responseFilePath($response);
					$this->_responseList[$tmpKey]["fileUrlDownload"]="index.php?ctrl=dashboard&action=ResponseDownloadFile&typeId=".$this->typeId."&_idResponse=".$response["_id"];
				}
			}
		}
		////	TRI PAR DÉFAUT ("RANK")  ||  TRI PAR NOMBRE DE VOTES
		if($orderByNbVotes==false || function_exists("array_column")==false){
			return $this->_responseList;
		}else{
			$responseList=$this->_responseList;
			$columnToSort=array_column($this->_responseList,"nbVotes");//Colonne où porte le tri
			array_multisort($columnToSort,SORT_DESC,$responseList);//Tri le tableau
			return $responseList;
		}
	}

	/********************************************************************************************************
	 * INFOS SUR UNE RÉPONSE
	 ********************************************************************************************************/
	public function getResponse($_idResponse)
	{
		//Parcourt la liste des réponses et renvoie la réponse demandée
		foreach($this->getResponses() as $response){
			if($response["_id"]==$_idResponse)  {return $response;}
		}
	}

	/********************************************************************************************************
	 * NOMBRE DE VOTES POUR LE SONDAGE OU POUR UNE RÉPONSE DU SONDAGE
	 ********************************************************************************************************/
	public function votesNb($_idResponse=false)
	{
		$sqlResponse=(!empty($_idResponse))  ?  "AND _idResponse=".Db::format($_idResponse)  :  null;
		return Db::getVal("SELECT count(DISTINCT _idUser) FROM ap_dashboardPollResponseVote WHERE _idPoll=".$this->_id." ".$sqlResponse);//"DISTINCT _idUser" car un user peut choisir plusieurs réponses
	}

	/********************************************************************************************************
	 * PERSONNES AYANT VOTÉ POUR LE SONDAGE OU POUR UNE RÉPONSE DU SONDAGE
	 ********************************************************************************************************/
	public function votesUsers($_idResponse=false)
	{
		$sqlResponse=(!empty($_idResponse))  ?  "AND _idResponse=".Db::format($_idResponse)  :  null;
		$usersVoters=Db::getCol("SELECT DISTINCT _idUser FROM ap_dashboardPollResponseVote WHERE _idPoll=".$this->_id." ".$sqlResponse);
		if(!empty($usersVoters)){
			$usersLabel=null;
			foreach($usersVoters as $tmpIdUser)  {$usersLabel.=Ctrl::getObj("user",$tmpIdUser)->getLabel().", ";}
			return Txt::trad("DASHBOARD_POLLS_votedBy")." ".trim($usersLabel,", ");
		}
	}

	/********************************************************************************************************
	 * POURCENTAGE DES VOTES POUR UNE RÉPONSE DU SONDAGE
	 ********************************************************************************************************/
	public function votesPercent($_idResponse)
	{
		return ($this->votesNbTotal()>0)  ?  round(($this->votesNb($_idResponse) / $this->votesNbTotal()) * 100)  :  0;
	}

	/********************************************************************************************************
	 * NOMBRE TOTAL DE VOTES POUR LE SONDAGE (GARDE EN CACHE)
	 ********************************************************************************************************/
	public function votesNbTotal()
	{
		if($this->_votesNbTotal===null)  {$this->_votesNbTotal=$this->votesNb();}
		return $this->_votesNbTotal;
	}

	/********************************************************************************************************
	 * L'USER COURANT A DÉJÀ VOTÉ LE SONDAGE ?
	 ********************************************************************************************************/
	public function curUserHasVoted()
	{
		return (Db::getVal("SELECT count(*) FROM ap_dashboardPollResponseVote WHERE _idPoll=".$this->_id." AND _idUser=".Ctrl::$curUser->_id) > 0);
	}

	/********************************************************************************************************
	 * VÉRIFIE SI LE SONDAGE EST TERMINÉ
	 ********************************************************************************************************/
	public function isFinished()
	{
		return (!empty($this->dateEnd) && Txt::formatDate($this->dateEnd,"dbDate","time")<time());
	}

	/********************************************************************************************************
	 * RÉCUPÈRE LES RÉSULTATS D'UN SONDAGE
	 ********************************************************************************************************/
	public function vuePollResult()
	{
		$vDatas["curObj"]=$this;
		return Ctrl::getVue(Req::curModPath()."vuePollResult.php", $vDatas);
	}

	/********************************************************************************************************
	 * RÉCUPÈRE LE FORMULAIRE DE VOTE D'UN SONDAGE
	 ********************************************************************************************************/
	public function vuePollForm($toVoteWithNews=false)
	{
		$vDatas["curObj"]=$this;
		$vDatas["formType"]=($toVoteWithNews==true)  ?  "newsForm"  :  "mainForm";//Différencie le formulaire des news et le principal
		$vDatas["submitButtonTooltip"]=(!empty($this->publicVote))  ?  Txt::trad("DASHBOARD_POLLS_publicVote")  :  Txt::trad("DASHBOARD_POLLS_voteTooltip");
		return Ctrl::getVue(Req::curModPath()."vuePollForm.php", $vDatas);
	}

	/********************************************************************************************************
	 * SURCHARGE : SUPPRESSION D'UN SONDAGE
	 ********************************************************************************************************/
	public function delete()
	{
		////	SUPPRIME CHAQUE REPONSES DU SONDAGE
		foreach($this->getResponses() as $response)
			{$this->deleteResponse($response["_id"],true);}
		////	SUPPRIME L'OBJET LUI-MÊME
		parent::delete();
	}

	/********************************************************************************************************
	 * SUPPRIME UNE RÉPONSE DU SONDAGE
	 * $forceDelete à false (édition du sondage) : ne supprime pas la réponse si le sondage a déjà été voté
	 ********************************************************************************************************/
	public function deleteResponse($_idResponse, $forceDelete=false)
	{
		////	SUPPRIME LES VOTES DE LA RÉPONSE, PUIS SUPPRIME LA RÉPONSE ELLE-MÊME
		if($this->editRight() && ($forceDelete==true || $this->votesNb($_idResponse)==0)){
			// SUPPRIME EN BDD
			Db::query("DELETE FROM ap_dashboardPollResponseVote WHERE _idPoll=".$this->_id." AND _idResponse=".Db::format($_idResponse));
			Db::query("DELETE FROM ap_dashboardPollResponse		WHERE _idPoll=".$this->_id." AND _id=".Db::format($_idResponse));
			// SUPPRIME LE FICHIER SI BESOIN
			$this->deleteReponseFile($_idResponse);
		}
	}

	/********************************************************************************************************
	 * PATH DU FICHIER D'UNE RÉPONSE ($response : "_id" + "fileName" nécessaires)
	 ********************************************************************************************************/
	public function responseFilePath($response)
	{
		return PATH_MOD_DASHBOARD.$response["_id"].".".File::extension($response["fileName"]);
	}

	/*******************************************************************************************************************************
	 * RÉPONSE : IMAGE À AFFICHER  ||  FICHIER À TÉLÉCHARGER
	 * $response : "_id" + "fileName" + "fileUrlDownload"
	 *******************************************************************************************************************************/
	public function responseFileDiv($response)
	{
		if(!empty($response["fileName"])){
			if(File::isType("editorImage",$response["fileName"]))	{$fileTag='<img src="'.$this->responseFilePath($response).'" class="fancyboxImages" '.Txt::tooltip($response["fileName"]).'>';}
			else													{$fileTag='<a href="'.$response["fileUrlDownload"].'" '.Txt::tooltip("download").'><img src="app/img/attachment.svg"> '.$response["fileName"].'</a>';}
			return "<div class='vPollsResponseFile'>".$fileTag."</div>";
		}
	}

	/********************************************************************************************************
	 * SUPPRIME LE FICHIER D'UNE RÉPONSE
	 ********************************************************************************************************/
	public function deleteReponseFile($_idResponse)
	{
		$response=$this->getResponse($_idResponse);
		if(!empty($response["fileName"]) && is_file($this->responseFilePath($response))){
			$isDeleted=unlink($this->responseFilePath($response));
			if($isDeleted==true)  {Db::query("UPDATE ap_dashboardPollResponse SET fileName=null WHERE _idPoll=".$this->_id." AND _id=".Db::format($_idResponse));}
			return $isDeleted;
		}
	}

	/********************************************************************************************************
	 * VUE : SURCHARGE DU MENU CONTEXTUEL
	 ********************************************************************************************************/
	public function contextMenu($options=null)
	{
		////	Export pdf du résultat d'un sondage
		if(Ctrl::$curUser->isGeneralAdmin()){
			$options["objOptions"][]=[
				"actionJs"=>"redir('index.php?ctrl=dashboard&action=ExportPollResult&typeId=".$this->typeId."')",
				"iconSrc"=>"download.svg",
				"label"=>Txt::trad("DASHBOARD_POLLS_exportPdf")
			];
		}
		////	Ajoute le nombre de votes pour le sondage (avec Tooltip si admin)
		$tooltipVotedBy=(Ctrl::$curUser->isSpaceAdmin())  ?  Txt::tooltip($this->votesUsers())  :  null;
		$options["objOptions"][]=[
			"iconSrc"=>"info.svg",
			"label"=>'<span class="cursorHelp" '.$tooltipVotedBy.'>'.str_replace('--NB_VOTES--',$this->votesNbTotal(),Txt::trad("DASHBOARD_POLLS_votesNbBis")).'</span>'
		];
		////	Date de fin de vote
		if(!empty($this->dateEnd)){
			$options["objOptions"][]=[
				"iconSrc"=>"finish.svg",
				"label"=>"<span style='cursor:default'>".Txt::trad("DASHBOARD_POLLS_dateEnd")." : ".Txt::dateLabel("dateDefault",$this->dateEnd)."</span>"
			];
		}
		////	Le vote est public
		if(!empty($this->publicVote)){
			$options["objOptions"][]=[
				"iconSrc"=>"eye.svg",
				"label"=>"<span style='cursor:default'>".Txt::trad("DASHBOARD_POLLS_publicVote")."</span>"
			];
		}
		////	Menu parent
		return parent::contextMenu($options);
	}
}