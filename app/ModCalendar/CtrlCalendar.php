<?php
/**
* This file is part of the Agora-Project Software package
*
* @copyleft Agora-Project <https://www.agora-project.net>
* @license GNU General Public License (GPL-2.0)
*/

//Namespace du parser ICal.php
use ICal\ICal;

/*
 * CONTROLEUR DU MODULE "CALENDAR"
 */
class CtrlCalendar extends Ctrl
{
	const moduleName="calendar";
	public static $moduleOptions=["createSpaceCalendar","adminAddRessourceCalendar","adminAddCategory"];
	public static $MdlObjects=["MdlCalendar","MdlCalendarEvent"];

	/********************************************************************************************************
	 * VUE : PAGE PRINCIPALE
	 ********************************************************************************************************/
	public static function actionDefault()
	{
		////	MODE D'AFFICHAGE  +  TPS DE REFERENCE
		$smallDisplay=(isset($_COOKIE["windowWidth"]) && $_COOKIE["windowWidth"]<=600);											//Affichage réduit (600px de width max)
		$displayMode=self::getPref("calendarDisplayMode");																		//Mode d'affichage en preference
		if(empty($displayMode))  {$displayMode="month";}																		//Sinon "month" par défaut
		if($smallDisplay==true && preg_match("/(week|7Days)/i",$displayMode))	{$displayMode="3Days";}							//Affichage réduit : switch de "week"/"7Days" à "3Days"
		elseif($smallDisplay==false && $displayMode=="3Days")					{$displayMode="week";}							//Affichage normal : switch de "3Days" à "week"
		$vDatas["displayMode"]=$displayMode;																					//Affichage courant
		$vDatas["displayModeList"]=($smallDisplay==true)  ?  ["month","3Days","1Day"]  :  ["month","week","workWeek","7Days"];	//Affichages disponibles
		$vDatas["curTime"]=$curTime=Req::isParam("curTime")  ?  Req::param("curTime")  :  time();								//Temps de référence
	
		////	HEIGHT DU FOOTER POUR CALCULER LE HEIGHT DES CALENDARS
		if(!empty($_SESSION["livecounterUsers"]))	{$vDatas["footerHeight"]=80;}
		elseif(Req::isMobile()==false)				{$vDatas["footerHeight"]=10;}
		else										{$vDatas["footerHeight"]=0;}

		////	DEBUT/FIN DE PERIODE : EN FONCTION DE $displayMode
		if($displayMode=="month")			{$strBegin="first day of this month 00:00:00";	$strEnd="last day of this month 23:59:59";	$strPrev="-1 month";	$strNext="+1 month";}
		elseif($displayMode=="week")		{$strBegin="monday this week 00:00:00";			$strEnd="sunday this week 23:59:59";		$strPrev="-1 week";		$strNext="+1 week";}
		elseif($displayMode=="workWeek")	{$strBegin="monday this week 00:00:00";			$strEnd="friday this week 23:59:59";		$strPrev="-1 week";		$strNext="+1 week";}
		elseif($displayMode=="7Days")		{$strBegin="today 00:00:00";					$strEnd="+6 day 23:59:59";					$strPrev="-7 day";		$strNext="+7 day";}
		elseif($displayMode=="3Days")		{$strBegin="today 00:00:00";					$strEnd="+2 day 23:59:59";					$strPrev="-3 day";		$strNext="+3 day";}
		elseif($displayMode=="1Day")		{$strBegin="today 00:00:00";					$strEnd="today 23:59:59";					$strPrev="-1 day";		$strNext="+1 day";}
		$timeBegin			=strtotime($strBegin,$curTime);		//Début de période affichée
		$timeEnd			=strtotime($strEnd,  $curTime);		//Fin de période affichée
		$vDatas["timePrev"]	=strtotime($strPrev, $timeBegin);	//Période précédente (tjs prendre $timeBegin en référence!)
		$vDatas["timeNext"]	=strtotime($strNext, $timeBegin);	//Période suivante (idem)

		////	LISTE DES JOURS AFFICHÉS
		if($displayMode=="month")	{$showTimeBegin=strtotime("monday this week 00:00:00",$timeBegin);  $showTimeEnd=strtotime("sunday this week 23:59:59",$timeEnd);}//Monday 1st week of month / Sunday last week of month
		else						{$showTimeBegin=$timeBegin;  $showTimeEnd=$timeEnd;}
		$publicHolidays =Trad::publicHolidays(date('Y',$curTime));											//Jours fériés de l'année
		$timeChangeDates=Txt::timeChangeDates(date('Y',$curTime));											//Temps de référence
		$monthCurtime=date("n",$curTime);																	//Mois de la période demandée
		for($dayTimeBegin=$showTimeBegin; $dayTimeBegin<=$showTimeEnd; $dayTimeBegin+=86400){				//Timestamps des jours affichées
			$dayYmd=date('Y-m-d',$dayTimeBegin);															//Jour Y-m-d
			$vDatas["periodDays"][$dayYmd]=[																//Ajoute le jour à la liste, avec Ymd en "key" :
				"dayTimeBegin" 		=>strtotime("today 00:00:00", $dayTimeBegin),							//Timestamp de début du jour
				"dayTimeEnd"		=>strtotime("today 23:59:59", $dayTimeBegin),							//Timestamp de fin du jour
				"dayOfWeek"			=>date("N", $dayTimeBegin),												//Jour de la semaine : 1 à 7 (lundi à dimanche)
				"dayOfMonth"		=>date("j", $dayTimeBegin),												//Jour du mois : 1 à 31
				"monthOfYear"		=>date("n", $dayTimeBegin),												//Mois de l'année : 1 à 12
				"isMonthCurtime"	=>(date("n", $dayTimeBegin)==$monthCurtime),							//Jour sur le mois de la période demandée ?
				"isToday"			=>($dayYmd==date('Y-m-d')),												//Date d'aujourd'hui
				"newEvtTimeBegin"	=>strtotime($dayYmd.' '.date('H:00')),									//Timestamp pour un nouvel evt sur le jour
				"publicHoliday"		=>(isset($publicHolidays[$dayYmd]) ? $publicHolidays[$dayYmd] : null),	//Label du jour ferie ?
				"summerChange"		=>($dayYmd==$timeChangeDates["summer"]),								//Jour de changement d'heure d'été
				"winterChange"		=>($dayYmd==$timeChangeDates["winter"])									//Jour de changement d'heure d'hiver
			];
		}

		////	LABEL DU MOIS AFFICHÉ
		if(date('Ym',$timeBegin)!=date('Ym',$timeEnd))	{$vDatas["monthLabel"]=Txt::timeLabel($timeBegin,'MMM')." / ".Txt::timeLabel($timeEnd,'MMM');}	//"Fev./Mar."	: semaine sur 2 mois
		elseif(Req::isMobile())							{$vDatas["monthLabel"]=Txt::timeLabel($timeBegin,'MMM');}										//"Fev."		: format réduit mobile
		else											{$vDatas["monthLabel"]=Txt::timeLabel($timeBegin,'MMMM');}										//"Fevrier"		: format par défaut
		if(Req::isMobile()==false || date('Y')!=date('Y',$timeBegin))	{$vDatas["monthLabel"].=" ".date((Req::isMobile()?'y':'Y'),$timeBegin);}		//Ajoute l'année (sauf mobile + année courante)

		////	MENU CONTEXTUEL DES ANNÉES/MOIS
		$vDatas["monthsYearsMenu"]=null;
		for($monthNb=1; $monthNb<=12; $monthNb++){
			$monthTime=strtotime(date('Y',$curTime).'/'.$monthNb.'/1');
			$vDatas["monthsYearsMenu"].='<a onclick="redir(\'index.php?ctrl=calendar&curTime='.$monthTime.'\')" class="'.(date('Y-m',$curTime)==date('Y-m',$monthTime)?'optionSelect':'option').'">'.Txt::timeLabel($monthTime,'MMMM').'</a>';
		}
		$vDatas["monthsYearsMenu"].='<hr>';
		for($yearNb=date('Y')-5; $yearNb<=date('Y')+3; $yearNb++){
			$yearTime=strtotime($yearNb.'-'.date('m',$curTime).'-01');
			$vDatas["monthsYearsMenu"].='<a onclick="redir(\'index.php?ctrl=calendar&curTime='.$yearTime.'\')" class="'.(date('Y',$curTime)==$yearNb?'optionSelect':'option').'">'.$yearNb.'</a>';
		}

		////	AGENDAS DISPONIBLES  +  AGENDAS AFFICHÉS
		$vDatas["readableCalendars"]=(empty($_SESSION["displayAdmin"]))  ?  MdlCalendar::readableCalendars()  :  MdlCalendar::affectationCalendars();
		$vDatas["displayedCalendars"]=[];
		$prefCalendars=Txt::txt2tab(Ctrl::getPref("displayedCalendars"));
		//// Affiche les agendas en préférence  OU  l'agenda principal (par défaut)
		foreach($vDatas["readableCalendars"] as $tmpCal){
			if(in_array($tmpCal->_id,$prefCalendars)  ||  (empty($prefCalendars) && ($tmpCal->isMainCalendar()))){
				$tmpCal->isDisplayed=true;
				$vDatas["displayedCalendars"][]=$tmpCal;
				if(empty($prefCalendars))  {break;}//Agenda principal par défaut : sort de la boucle
			}
		}
		////	Tjs aucun "displayedCalendars" : affiche le 1er "readableCalendars"
		if(empty($vDatas["displayedCalendars"]) && !empty($vDatas["readableCalendars"]))
			{$vDatas["displayedCalendars"][]=$vDatas["readableCalendars"][0];}

		////	AGENDAS AFFICHÉS : RECUPÈRE LA VUE (VueCalendarMonth/VueCalendarWeek)  &&  LISTE DES EVENEMENTS
		foreach($vDatas["displayedCalendars"] as $cptCal=>$tmpCal){
			//// DROIT D'AJOUTER OU PROPOSER DES EVT
			$tmpCal->urlNewEvt=MdlCalendarEvent::getUrlNew().'&_idCal='.$tmpCal->_id;
			if($tmpCal->addContentRight())		{$tmpCal->addEvtTooltip=Txt::tooltip("CALENDAR_addEvtTooltip");}
			elseif($tmpCal->addProposeEvt())	{$tmpCal->addEvtTooltip=Txt::tooltip("CALENDAR_proposeEvtTooltip");}
			else								{$tmpCal->addEvtTooltip=null;}
			//// EVENEMENTS POUR CHAQUE JOUR
			$tmpCal->evtListDays=[];																											//Init la liste des evts pour chaque jour de la période affichée
			$tmpCal->evtListDisplayed=$tmpCal->evtList($showTimeBegin, $showTimeEnd, 1, true);													//Evts sur toute la période affichée ($accessRightMin=1, $categoryFilter=true)
			foreach($vDatas["periodDays"] as $dayYmd=>$tmpDay){																					//Récupère les Evt pour chaque jour :
				$tmpCal->evtListDays[$dayYmd]=[];																								//Init les evts du jour
				$evtListDay=MdlCalendar::dayEvtList($tmpCal->evtListDisplayed,$tmpDay["dayTimeBegin"],$tmpDay["dayTimeEnd"]);					//Récupère uniquement les evts du jour
				foreach($evtListDay as $tmpEvt){																								//Parcourt chaque événement du jour :
					if(!empty($tmpEvt->important))	{$tmpEvt->title.='<img src="app/img/important.svg">';}										//Evt important
					if(!empty($tmpEvt->periodType))	{$tmpEvt->title.='<img src="app/img/repeat.svg">';}											//Evt periodique/répété
					$tmpEvt->tooltip=$tmpEvt->title.'<br>'.$tmpEvt->dateLabel();																//Tooltip avec title et date détaillée
					$tmpEvt->contextMenuOptions=["launcherPosition"=>"float", "_idCal"=>$tmpCal->_id, "evtDeleteTime"=>$tmpEvt->timeBegin];	//Options du menu contextuel
					$tmpCal->evtListDays[$dayYmd][]=$tmpEvt;																					//Ajoute l'evt à la liste !
				}
				////	Tri des evts par Heure: Minute
				usort($tmpCal->evtListDays[$dayYmd],function($objA,$objB){
					return (date("Hi",$objA->timeBegin) - date("Hi",$objB->timeBegin));
				});
			}
			//// RÉCUPÈRE ENFIN LA VUE DE L'AGENDA
			$tmpCal->isFirstCal=($cptCal==0);
			$vCalDatas=$vDatas;
			$vCalDatas["tmpCal"]=$tmpCal;
			$calendarVue=($displayMode=="month") ? "VueCalendarMonth.php" : "VueCalendarWeek.php";
			$tmpCal->calendarVue=self::getVue(Req::curModPath().$calendarVue, $vCalDatas);
		}

		////	PROPOSITIONS D'EVT (AGENDAS DISPOS EN ECRITURE)
		$vDatas["evtPropositions"]=[];
		foreach(MdlCalendar::readableCalendars() as $tmpCal){
			if($tmpCal->editContentRight()){
				$evtPropositions=Db::getObjTab("calendarEvent", "SELECT T1.* FROM ap_calendarEvent T1, ap_calendarEventAffectation T2 WHERE T1._id=T2._idEvt AND T2.confirmed IS NULL AND (T1._idUser!=".Ctrl::$curUser->_id." OR guest IS NOT NULL) AND T2._idCal=".$tmpCal->_id);
				foreach($evtPropositions as $tmpEvt){
					if($tmpEvt->evtIsPast(time()-5184000))  {$tmpEvt->affectationDelete($tmpCal->_id);}	//Supprime la proposition si > 60 jours
					else{																				//Ajoute la proposition d'evt avec les détails pour la confirmation
						$evtPropLabel=$tmpEvt->title.'<hr>'.$tmpEvt->dateLabel().'<hr>'.ucfirst(Txt::trad("OBJ_LABEL_calendar")).' : '.$tmpCal->title;		//Titre/Date de l'evt + Agenda
						$evtPropDetails=$evtPropLabel.'<hr>'.Txt::trad("CALENDAR_evtProposedBy").' '.$tmpEvt->autorDate(true);								//Idem + Auteur de l'evt
						if($tmpEvt->description)  {$evtPropDetails.="<hr>".ucfirst(Txt::trad("description"))." : ".Txt::reduce($tmpEvt->description);}		//Idem + Description
						$vDatas["evtPropositions"][]=["_idEvt"=>$tmpEvt->_id, "_idCal"=>$tmpCal->_id, "evtPropLabel"=>$evtPropLabel, "evtPropDetails"=>$evtPropDetails];												
					}
				}
			}
		}

		////	SYNTHESE DES AGENDAS (SI + D'UN AGENDA)
		if(count($vDatas["displayedCalendars"])>1 && Req::isMobile()==false){
			$vDatas["periodSynthese"]=[];																													//Jours à afficher pour la synthese
			foreach($vDatas["periodDays"] as $dayYmd=>$tmpDay){																								//Parcourt chaque jour affiché
				if($displayMode=="month" && $tmpDay["isMonthCurtime"]==false)  {continue;}																	//Continue si le jour est hors période du mois affiché
				$tmpDay["dayEvtList"]=[];																													//Init les evts du jour
				foreach($vDatas["displayedCalendars"] as $tmpCal)																							//Parcourt chaque agenda affiché
					{$tmpDay["dayEvtList"][$tmpCal->_id]=MdlCalendar::dayEvtList($tmpCal->evtListDisplayed,$tmpDay["dayTimeBegin"],$tmpDay["dayTimeEnd"]);}	//Récupère les evts du jour
				$vDatas["periodSynthese"][$dayYmd]=$tmpDay;																									//Ajoute le jour de la synthese
			}
		}
	
		////	AFFICHE LA VUE
		static::displayPage("VueIndex.php",$vDatas);
	}

	/********************************************************************************************************
	 * AJAX : MODIFIE LE DÉBUT/FIN D'UN EVT VIA DRAG/DROP
	 ********************************************************************************************************/
	public static function actionEvtChangeTime()
	{
		////	Récupère l'evt et Controle l'accès
		$curObj=Ctrl::getCurObj();
		if($curObj->editRight()==false || Req::isParam("newTimeBegin")==false){
			$result["error"]=true;
		}else{
			////	Update la date de l'evt en Bdd
			$timeBeginEndDiff=strtotime($curObj->dateEnd) - strtotime($curObj->dateBegin);
			$newTimeBegin=(int)Req::param("newTimeBegin");
			$newTimeEnd=($newTimeBegin + $timeBeginEndDiff);
			$dateBegin=date("Y-m-d H:i:s",$newTimeBegin);
			$dateEnd=date("Y-m-d H:i:s",$newTimeEnd);
			$curObj=$curObj->editRecord("dateBegin=".Db::format($dateBegin).", dateEnd=".Db::format($dateEnd));
			////	Renvoie les nouvelles propriétés de l'evt
			$result["attributes"]=$curObj->attributes();
			$result["evtLabelDate"]=$curObj->dateLabel("mini");
			$result["tooltip"]=$curObj->title.'<br>'.$curObj->dateLabel();
			$result["changed"]=true;
		}
		////	Retourne le résultat
		echo json_encode($result);
	}

	/********************************************************************************************************
	 * PLUGINS DU MODULE
	 ********************************************************************************************************/
	public static function getPlugins($params)
	{
		$pluginsList=[];
		//// Liste des agendas accessibles en lecture
		foreach(MdlCalendar::readableCalendars() as $tmpCal){
			//// Liste des evts ($periodBegin=null, $periodEnd=null, $accessRightMin=1, $categoryFilter=false, $pluginParams=$params)
			foreach($tmpCal->evtList(null, null, 1, false, $params) as $tmpEvt){
				//// Vérif si l'evt n'a pas déjà été ajouté (car peut être affecté à plusieurs agendas) && se limite à 100 evt max (cf. affichage des nouveaux evt après import de fichier Ical)
				if(empty($pluginsList[$tmpEvt->typeId]) && count($pluginsList)<100){
					$tmpEvt->pluginIcon=self::moduleName."/icon.svg";
					$tmpEvt->pluginLabel  =$tmpEvt->dateLabel("dateNum")." : ".$tmpEvt->title;
					$tmpEvt->pluginTooltip=$tmpEvt->dateLabel()."<hr>".$tmpEvt->affectedCalendarsLabel();
					$tmpEvt->pluginJsIcon="window.top.redir('".$tmpEvt->getUrl()."')";//Affiche l'evt dans son principal agenda (surcharge "getUrl()")
					$tmpEvt->pluginJsLabel=$tmpEvt->lightboxVue();//Affiche l'evt en détail
					$pluginsList[$tmpEvt->typeId]=$tmpEvt;
				}
			}
		}
		return $pluginsList;
	}

	/********************************************************************************************************
	 * VUE : EDITION D'UN AGENDA
	 ********************************************************************************************************/
	public static function actionVueEditCalendar()
	{
		//Init
		$curObj=Ctrl::getCurObj();
		if($curObj->isNew() && MdlCalendar::addRight()==false)	{self::noAccessExit();}
		else													{$curObj->editControl();}
		////	Valide le formulaire
		if(Tool::formControl()){
			//Enregistre & recharge l'objet
			$timeSlot=Req::param("timeSlotBegin")."-".Req::param("timeSlotEnd");
			$typeCalendar=$curObj->isNew() ? ", type='ressource'" : null;
			$curObj=$curObj->editRecord("title=".Db::param("title").", description=".Db::param("description").", timeSlot=".Db::format($timeSlot).", propositionNotify=".Db::param("propositionNotify").", propositionGuest=".Db::param("propositionGuest").$typeCalendar);
			static::lightboxRedir();
		}
		////	Affiche la vue
		$vDatas["curObj"]=$curObj;
		$vDatas["hidePropositionGuest"]=(Db::getVal("SELECT count(*) FROM ap_space WHERE public=1")==0);//Masque l'option s'il n'y a pas d'espace public disponible
		static::displayPage("VueEditCalendar.php",$vDatas);
	}

	/********************************************************************************************************
	 * VUE : EDITION D'UN EVENEMENT D'AGENDA
	 ********************************************************************************************************/
	public static function actionVueEditCalendarEvent()
	{
		////	INIT
		$curObj=Ctrl::getCurObj();
		$curObj->editControl();
	
		////	VALIDE LE FORMULAIRE
		if(Tool::formControl()){
			////	PREPARE L'ENREGISTREMENT DES PRINCIPAUX CHAMPS : DATE, PÉRIODICITÉ, ETC
			$dateBegin=Txt::formatDate(Req::param("dateBegin")." ".Req::param("timeBegin"), "inputDatetime", "dbDatetime");
			$dateEnd  =Txt::formatDate(Req::param("dateEnd")." ".Req::param("timeEnd"), "inputDatetime", "dbDatetime");
			$periodDateEnd=$periodValues=$periodDateExceptions=null;
			if(Req::isParam("periodType")){
				$periodDateEnd=Txt::formatDate(Req::param("periodDateEnd"), "inputDate", "dbDate");
				$periodValues=Txt::tab2txt(Req::param("periodValues_".Req::param("periodType")));
				if(Req::isParam("periodDateExceptions")){
					$periodDateExceptions=[];
					foreach(Req::param("periodDateExceptions") as $tmpDay)  {$periodDateExceptions[]=Txt::formatDate($tmpDay,"inputDate","dbDate");}
				}
			}
			////	ENREGISTRE L'EVT
			$isNew=$curObj->isNew();//Nouvel objet : avant editRecord() et le nouvel _id
			$curObj=$curObj->editRecord("title=".Db::param("title").", description=".Db::param("description").", dateBegin=".Db::format($dateBegin).", dateEnd=".Db::format($dateEnd).", allDay=".Db::param("allDay").", location=".Db::param("location").", _idCat=".Db::param("_idCat").", important=".Db::param("important").", contentVisible=".Db::param("contentVisible").", visioUrl=".Db::param("visioUrl").", periodType=".Db::param("periodType").", periodValues=".Db::format($periodValues).", periodDateEnd=".Db::format($periodDateEnd).", periodDateExceptions=".Db::formatTab2txt($periodDateExceptions));
			////	NOTIF POUR LES INVITÉS ("Proposition examiné par un admin")
			if(Ctrl::$curUser->isGuest() && Req::isParam("guest"))
				{Ctrl::notify("EDIT_guestElementRegistered");}
			////	MODIF D'EVT : RÉINITIALISE LES AFFECTATIONS AUX AGENDAS
			$confirmedCalsRenew=[];
			if($isNew==false){
				foreach(MdlCalendar::affectationCalendars() as $tmpCal){												//Agendas pouvant être affecté à l'evt
					if($curObj->isAffectedCalendar($tmpCal,true))	{$confirmedCalsRenew[]=$tmpCal->_id;}				//Incrémente les affectations déjà confirmées (agendas en lecture avec proposition confirmée)
					if($curObj->isAffectedCalendar($tmpCal))		{$curObj->affectationDelete($tmpCal->_id,true);}	//Supprime l'affectation (Confirmation/Proposition)
				}
			}
			////	RE-ATTRIBUE LES AFFECTATIONS AUX AGENDAS
			$affectedUserIds=[];
			foreach(Req::param("affectationCalendars") as $_idCal){
				$tmpCal=Ctrl::getObj("calendar",$_idCal);																											//Récupère l'agenda
				if(in_array($tmpCal,MdlCalendar::affectationCalendars())){																							//Verif si l'agenda peut être affecté à l'evt
					$isProposed=(Req::isParam("proposeCalendars") && in_array($_idCal,Req::param("proposeCalendars")));												//Verif si l'evt est proposé
					$isConfirmed=($isProposed==false && ($tmpCal->addContentRight() || in_array($_idCal,$confirmedCalsRenew)));										//Verif si l'evt est confirmé (ou re-confirmé)
					Db::query("INSERT INTO ap_calendarEventAffectation SET _idEvt=".$curObj->_id.", _idCal=".$tmpCal->_id.", confirmed=".Db::format($isConfirmed));	//Affectation à l'agenda
					if($isConfirmed==false && $tmpCal->propositionNotify==true)																						//Notif d'une proposition : proprios de l'agenda
						{$affectedUserIds=array_merge($affectedUserIds,$tmpCal->affectedUserIds(true));}
				}
			}
			////	NOTIFIE PAR MAIL LA PROPOSITION D'EVT : PROPRIOS DES AGENDAS CONCERNES
			if(!empty($affectedUserIds)){
				$evtTitleDate=$curObj->title." : ".$curObj->dateLabel();
				$mailSubject=Txt::trad("CALENDAR_propositionEmailSubject")." ".$curObj->autorLabel();
				$mailMessage=str_replace(["--AUTOR_LABEL--","--EVT_TITLE_DATE--","--EVT_DESCRIPTION--"], [$curObj->autorLabel(),$evtTitleDate,$curObj->description], Txt::trad("CALENDAR_propositionEmailMessage"));
				Tool::sendMail($affectedUserIds, $mailSubject, $mailMessage, ["noNotify"]);
			}
			////	NOTIFIE PAR MAIL LA CREATION D'EVT (PERSONNES AFFECTEES AUX AGENDAS DE L'EVT)
			if(Req::isParam("notifMail") && $curObj->editRight()){
				$objLabel=$curObj->dateLabel()." : <b>".$curObj->title."</b>";
				$icalPath=self::getIcal($curObj, true);
				$icsFile=[["path"=>$icalPath, "name"=>Txt::clean($curObj->title).".ics"]];
				$curObj->sendMailNotif($objLabel, $icsFile);
				File::rm($icalPath);
			}
			////	Ferme la page
			static::lightboxRedir();
		}

		////	AFFICHE LE FORMULAIRE
		////	Agendas disponibles pour les affectations
		$vDatas["affectationCalendars"]=MdlCalendar::affectationCalendars();
		foreach($vDatas["affectationCalendars"] as $tmpCal){
			$tmpCal->inputType=($tmpCal->addContentRight())  ?  "affectation"  :  "proposition";															//Affectation / proposition d'evt
			$tmpCal->tooltip=($tmpCal->inputType=="proposition")  ?  Txt::trad("CALENDAR_proposeEvtTooltip")  :  Txt::trad("CALENDAR_addEvtTooltip2");		//Tooltip du label : "Proposer" / "Ajouter l'événement"
			if(!empty($tmpCal->description))  {$tmpCal->tooltip.="<hr>".$tmpCal->description;}																//Ajoute la description de l'agenda
			if($tmpCal->inputType=="proposition")  {$tmpCal->title.=" &ast;";}																				//Title : ajoute un asterisk pour les proposition
			$tmpCal->proposeOption=($tmpCal->isPersonal() && $tmpCal->addContentRight() && $tmpCal->isMyPersoCalendar()==false);							//Option de proposition d'evt : agenda perso "writable"
		}
		////	Nouvel evt : dates par défaut
		if($curObj->isNew()){
			if(Req::isParam("newEvtAllDay")){
				$curObj->allDay=true;
				$curObj->dateBegin	=date("Y-m-d 00:00:00",Req::param("newEvtTimeBegin"));
				$curObj->dateEnd	=date("Y-m-d 23:59:59",Req::param("newEvtTimeBegin"));
			}else{
				$curObj->dateBegin =Req::isParam("newEvtTimeBegin")	? date("Y-m-d H:i:s",Req::param("newEvtTimeBegin")) : date("Y-m-d H:00",time()+3600);
				$curObj->dateEnd   =Req::isParam("newEvtTimeEnd")	? date("Y-m-d H:i:s",Req::param("newEvtTimeEnd"))   : date("Y-m-d H:00",strtotime($curObj->dateBegin)+3600);
			}
		}
		////	Affiche la vue
		$vDatas["curObj"]=$curObj;
		foreach(Txt::txt2tab($curObj->periodDateExceptions) as $tmpDate)  {$vDatas["periodDateExceptions"][]=Txt::formatDate($tmpDate,"dbDate","inputDate");}
		static::displayPage("VueEditCalendarEvent.php",$vDatas);
	}

	/********************************************************************************************************
	 * AJAX : CONTROL DES CRÉNEAUX HORAIRES DES AGENDAS SÉLECTIONNÉS
	 ********************************************************************************************************/
	public static function actionTimeSlotBusy()
	{
		if(Req::isParam(["dateTimeBegin","dateTimeEnd","calendarIds"])){							//Vérif la présence des params
			$timeSlotBusy=null;																		//Init le TimeSlotBusy final
			$timeSlotBegin=Txt::formatDate(Req::param("dateTimeBegin"),"inputDatetime","time")+1;	//Début/fin du timeSlot : décale de 1 sec. pour eviter les faux positifs (ex: 11h-12h recherché mais dispo et 12h-13h occupé)
			$timeSlotEnd  =Txt::formatDate(Req::param("dateTimeEnd"),"inputDatetime","time")-1;		//Idem
			$timeSlotDayBegin=strtotime(date("Y-m-d 00:00:00",$timeSlotBegin));						//Début/fin du jour du timeSlot (récupère ainsi les récurrences)
			$timeSlotDayEnd=strtotime(date("Y-m-d 23:59:59",$timeSlotEnd));							//Idem
			foreach(Req::param("calendarIds") as $_idCal){											//Parcourt les agendas sélectionnés (sans "getCurObjects()", sinon on récupère pas les agendas pour "proposition")
				$tmpCal=self::getObj("calendar", $_idCal);											//Récupère l'agenda
				$timeSlotBusyCal=null;																//Init le TimeSlotBusy de l'agenda
				foreach($tmpCal->evtList($timeSlotDayBegin, $timeSlotDayEnd, 0) as $tmpEvt){		//Evts sur le jour du timeSlot, avec les evts périodiques/répétés ($accessRightMin=0)
					if(MdlCalendar::evtInPeriod($tmpEvt,$timeSlotBegin,$timeSlotEnd) && $tmpEvt->_id!=Req::param("_evtId")){	//Vérif si l'evt s'il est sur le timeSlot (sauf celui en cours d'édition : cf. modif d'evt)
						$timeSlotBusyCal.=$tmpEvt->dateLabel().' : '.Txt::reduce($tmpEvt->title,100);
					}
				}
				//L'agenda est occupé?
				if(!empty($timeSlotBusyCal)){
					$timeSlotBusy.='<table><tr><td>'.$tmpCal->title.'</td><td>'.$timeSlotBusyCal.'</td></tr></table>';
				}
			}
			//Retourne le message
			echo $timeSlotBusy;
		}
	}

	/********************************************************************************************************
	 * VUE : EVENEMENTS QUE L'USER COURANT A CRÉÉ
	 ********************************************************************************************************/
	public static function actionMyEvents()
	{
		$sqlSortEvents=Req::isParam("sortEvents")  ?  "`".Txt::clean(Req::param("sortEvents"),"max")."`"  :  "`dateCrea`";
		$vDatas["myEvents"]=Db::getObjTab("calendarEvent","SELECT * FROM ap_calendarEvent WHERE _idUser=".Ctrl::$curUser->_id." ORDER BY ".$sqlSortEvents." DESC");
		static::displayPage("VueMyEvents.php",$vDatas);
	}

	/********************************************************************************************************
	 * AJAX : VALIDE / DECLINE UNE PROPOSITION D'ÉVÉNEMENT
	 ********************************************************************************************************/
	public static function actionEvtPropositionConfirm()
	{
		$curCal=Ctrl::getCurObj();																								//Agenda concerné et  (cf. "typeId")
		if($curCal->editContentRight()){																						//Vérif son droit d'accès
			$curEvt=Ctrl::getObj("calendarEvent",Req::param("_idEvt"));															//Evt concerné
			$notifMail=(!empty($curEvt->guestMail))  ?  $curEvt->guestMail  :  Ctrl::getObj("user",$curEvt->_idUser)->mail;		//Email pour la notif
			if(Req::isParam("isConfirmed"))	{Db::query("UPDATE ap_calendarEventAffectation SET confirmed=1 WHERE _idEvt=".(int)$curEvt->_id." AND _idCal=".$curCal->_id);}	//Valide la proposition
			else							{$curEvt->affectationDelete($curCal->_id);}																						//Invalide la proposition
			if(!empty($notifMail)){																																			//Envoi une notif par email
				$mailSubject=Req::isParam("isConfirmed")  ?  Txt::trad("CALENDAR_evtProposeConfirmedMail")." ".Ctrl::$curUser->getLabel()  :  Txt::trad("CALENDAR_evtProposeDeclinedMail");
				$mailMessage=$mailSubject." : <br><br>".
							 $curEvt->title." : ".$curEvt->dateLabel()."<br><br>".
							 ucfirst(Txt::trad("OBJ_LABEL_calendar"))." : ".$curCal->title;
				Tool::sendMail($notifMail, $mailSubject, $mailMessage, ["noNotify"]);
			}
		}
	}

	/********************************************************************************************************
	 * VUE : DÉTAILS D'UN ÉVÉNEMENT
	 ********************************************************************************************************/
	public static function actionVueCalendarEvent()
	{
		$curObj=Ctrl::getCurObj();
		$curObj->readControl();
		$vDatas["curObj"]=$curObj;						//Récup l'evt
		$vDatas["labelPeriod"]=$curObj->periodLabel();	//Périodicité de l'événement
		if($curObj->contentVisible=="prive")				{$vDatas["contentVisibility"]=Txt::trad("CALENDAR_visibilityPrivate");}		//Affichage privée
		elseif($curObj->contentVisible=="public_cache")		{$vDatas["contentVisibility"]=Txt::trad("CALENDAR_visibilityPublicHide");}	//Affichage de la plage horaire
		static::displayPage("VueCalendarEvent.php",$vDatas);	//Affiche lapage
	}

	/********************************************************************************************************
	 * IMPORT D'ÉVÉNEMENTS AU FORMAT .ICAL DANS UN AGENDA (cf. "MdlCalendar->contextMenu()")
	 ********************************************************************************************************/
	public static function actionImportEvents()
	{
		////	Init
		$calendar=Ctrl::getCurObj();
		if($calendar->editContentRight()==false)  {Ctrl::noAccessExit();}
		$vDatas=[];
		////	VALIDE LE FORMULAIRE (sélection du fichier ou des evts à importer)
		if(Tool::formControl()){
			////	PRÉPARE LE TABLEAU D'IMPORT
			if(isset($_FILES["importFile"]) && is_file($_FILES["importFile"]["tmp_name"])){
				require 'ICalParser.php';
				$ICAL=new ICal($_FILES["importFile"]["tmp_name"]);
				//// Formate les evenements à importer
				if(empty($ICAL->cal["VEVENT"]))  {Ctrl::notify("Ical import error");}
				else{
					//// Init la liste des evt
					$vDatas["eventList"]=[];
					$timeMaxEvt=Req::isParam("ignoreOldEvt") ? strtotime("-1 year") : strtotime("-10 year");
					//// Parcourt chaque evt parsé :  vérif les infos de base, que l'evt n'a pas déjà été ajouté et qu'il n'est pas obsolète
					foreach($ICAL->cal["VEVENT"] as $tmpEvt){
						if(isset($tmpEvt["DTSTART"]) && isset($tmpEvt["SUMMARY"]) && isset($tmpEvt["UID"]) && empty($vDatas["eventList"][$tmpEvt["UID"]]) && strtotime($tmpEvt["DTSTART"]) > $timeMaxEvt){
							//// TITRE / DESCRIPTION
							$tmpEvt["db_title"]=Txt::clean($tmpEvt["SUMMARY"],"min");
							$tmpEvt["db_description"]=(!empty($tmpEvt["DESCRIPTION"]))  ?  Txt::clean($tmpEvt["DESCRIPTION"],"min")  :  null;
							//// DEBUT / FIN DE L'EVT
							$tmpEvt["db_dateBegin"]=$tmpEvt["db_dateEnd"]=date("Y-m-d H:i:s",strtotime($tmpEvt["DTSTART"]));
							if(isset($tmpEvt["DTEND"])){
								$tmpEvt["db_dateEnd"]=date("Y-m-d H:i:s",strtotime($tmpEvt["DTEND"]));
								if(strlen($tmpEvt["DTEND"])==8)  {$tmpEvt["db_dateEnd"]=date("Y-m-d H:i:s",(strtotime($tmpEvt["DTEND"])-86400));}//Cf evt "full day" de G-Calendar
							}
							//// EVT PÉRIODIQUE
							$tmpEvt["db_periodType"]=$tmpEvt["db_periodValues"]=$tmpEvt["db_periodDateEnd"]=null;
							if(!empty($tmpEvt["RRULE"])){
								$tmpRRULE=$tmpEvt["RRULE"];
								$tabRRULE=explode(";",$tmpRRULE);
								if(stristr($tmpRRULE,"FREQ=WEEKLY") && stristr($tmpRRULE,"BYDAY=")){			////Chaque jour de semaine
									$tmpEvt["db_periodType"]="weekDay";
									foreach($tabRRULE as $rruleValue){//Jours de la période
										if(stristr($rruleValue,"BYDAY="))  {$tmpEvt["db_periodValues"]=str_replace(['BYDAY=',',','MO','TU','WE','TH','FR','SA','SU'], ['','@@',1,2,3,4,5,6,7], $rruleValue);}
									}
								}
								elseif(stristr($tmpRRULE,"FREQ=MONTHLY")){										////Chaque mois
									$tmpEvt["db_periodType"]="month";
									$tmpEvt["db_periodValues"]="@@1@@2@@3@@4@@5@@6@@7@@8@@9@@10@@11@@12@@";
								}
								elseif(stristr($tmpRRULE,"FREQ=YEARLY")){										////Chaque mois
									$tmpEvt["db_periodType"]="year";
									$tmpEvt["db_periodValues"]=null;
								}
								if(stristr($tmpRRULE,"UNTIL=")){												////Fin de périodicité
									foreach($tabRRULE as $rruleValue){
										if(stristr($rruleValue,"UNTIL=")){
											$tmpEvt["db_periodDateEnd"]=substr(intval(str_replace('UNTIL=','',$rruleValue)), 0, 8);
											$tmpEvt["db_periodDateEnd"]=date('Y-m-d', strtotime($tmpEvt["db_periodDateEnd"]));
										}
									}
								}
							}
							//// Verif si l'evt est dejà present en Bdd
							$tmpEvt["isPresent"]=(Db::getVal("SELECT count(*) FROM ap_calendarEvent T1, ap_calendarEventAffectation T2 WHERE T1._id=T2._idEvt AND T2._idCal=".$calendar->_id." AND T1.title=".Db::format($tmpEvt["db_title"])." AND T1.dateBegin=".Db::format($tmpEvt["db_dateBegin"])." AND T1.dateEnd=".Db::format($tmpEvt["db_dateEnd"])) > 0);
							//// Ajoute l'evt à la liste
							$vDatas["eventList"][$tmpEvt["UID"]]=$tmpEvt;
						}
					}
				}
			}
			////	IMPORTE LES ÉVÉNEMENTS SELECTIONNES
			elseif(Req::isParam("eventList")){
				foreach(Req::param("eventList") as $tmpEvt){
					if(!empty($tmpEvt["checked"])){
						//// Créé et enregistre l'événement
						$curObj=new MdlCalendarEvent();
						$tmpEvt["db_description"]=str_replace('\n','<br>',$tmpEvt["db_description"]);
						$curObj=$curObj->editRecord("title=".Db::format($tmpEvt["db_title"]).", description=".Db::format($tmpEvt["db_description"]).", dateBegin=".Db::format($tmpEvt["db_dateBegin"]).", dateEnd=".Db::format($tmpEvt["db_dateEnd"]).", periodType=".Db::format($tmpEvt["db_periodType"]).", periodValues=".Db::format($tmpEvt["db_periodValues"]).", periodDateEnd=".Db::format($tmpEvt["db_periodDateEnd"]));
						//Affecte à l'agenda courant
						Db::query("INSERT INTO ap_calendarEventAffectation SET _idEvt=".$curObj->_id.", _idCal=".$calendar->_id.", confirmed=1");
					}
				}
				//// Ferme la page
				static::lightboxRedir();
			}
		}
		////	Affiche le menu d'Import/Export
		static::displayPage("VueImportEvents.php",$vDatas);
	}

	/********************************************************************************************************
	 * DOWNLOAD LES ÉVÉNEMENTS D'UN AGENDA AU FORMAT .ICAL  (cf. "MdlCalendar->contextMenu()")
	 ********************************************************************************************************/
	public static function actionExportEvents()
	{
		$calendar=Ctrl::getCurObj();
		$calendar->readControl();
		self::getIcal($calendar);
	}

	/********************************************************************************************************
	 * EXPORT .ICAL :
	 * Tester affichage Thunderbird / Outlook / G. Calendar  (tester sur https://icalendar.org)
	 ********************************************************************************************************/
	public static function getIcal($curObj, $tmpFile=false)
	{
		////	EVENEMENT SPÉCIFIÉ : RÉCUPÈRE L'AGENDA PARENT/PRINCIPAL
		if($curObj::objectType=="calendarEvent"){
			$evtList=[$curObj];
			$calendar=$curObj->containerObj();
		}
		////	AGENDA SPÉCIFIÉ : RÉCUPÈRE SES ÉVÉNEMENTS
		elseif($curObj::objectType=="calendar"){
			$timePeriodBegin=time() - TIME_1YEAR;							//Début : year -1
			$timePeriodEnd  =time() + (TIME_1YEAR * 5);						//Fin : year +5
			$evtList=$curObj->evtList($timePeriodBegin, $timePeriodEnd, 1);	//Accès en lecture ou+
			$calendar=$curObj;
		}

		////	FICHIER ICAL AVEC LES ÉVÉNEMENTS
		if(!empty($evtList)){
			////	INIT
			$RL="\r\n";
			$evtIcalList=[];
			////	LABEL DE L'AGENDA
			if(!is_object($calendar))  {$icalName=null;}
			else{
				$icalName='NAME:'.Txt::clean($calendar->title).$RL.
						  'DESCRIPTION:'.Txt::clean($calendar->description).$RL;
			}
			////	DEBUT DU ICAL
			$ICAL = 'BEGIN:VCALENDAR'.$RL.
					'VERSION:2.0'.$RL.
					'PRODID:-//Omnispace.fr//Omnispace Calendar//EN'.$RL.
					'CALSCALE:GREGORIAN'.$RL.
					'METHOD:PUBLISH'.$RL.
					$icalName.
					'BEGIN:VTIMEZONE'.$RL.
					'TZID:'.self::$curTimezone.$RL.
					"BEGIN:STANDARD".$RL.//heure d'hiver en octobre
					"DTSTART:19701025T030000".$RL.
					"TZOFFSETFROM:".self::icalHour(1).$RL.
					"TZOFFSETTO:".self::icalHour(0).$RL.
					"TZNAME:CET".$RL.
					"RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU".$RL.
					"END:STANDARD".$RL.
					"BEGIN:DAYLIGHT".$RL.//Heure d'été en mars
					"DTSTART:19700329T020000".$RL.
					"TZOFFSETFROM:".self::icalHour(0).$RL.
					"TZOFFSETTO:".self::icalHour(1).$RL.
					"TZNAME:CEST".$RL.
					"RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU".$RL.
					"END:DAYLIGHT".$RL.
					"END:VTIMEZONE".$RL;
			////	LISTE DES EVENEMENTS
			foreach($evtList as $tmpEvt){
				//// AJOUTE L'EVT UNE SEULE FOIS : CF EVT PERIODIQUES/RÉPÉTÉS
				if(in_array($tmpEvt->_id,$evtIcalList))	{continue;}
				else									{$evtIcalList[]=$tmpEvt->_id;}
				//// DEBUT/FIN DE L'EVT ("allDay"?)
				if(!empty($tmpEvt->allDay)){
					$DTSTART='VALUE=DATE:'.date("Ymd",strtotime($tmpEvt->dateBegin));		//Ex: 20301231
					$DTEND  ='VALUE=DATE:'.date("Ymd",strtotime($tmpEvt->dateEnd)+86400);	//Ex: 20310101
				}else{
					$DTSTART='TZID='.self::icalDate($tmpEvt->dateBegin,true);
					$DTEND  ='TZID='.self::icalDate($tmpEvt->dateEnd,true);
				}
				//// DETAILS DE L'EVT
				$ICAL.= 'BEGIN:VEVENT'.$RL.
						'UID:'.md5($tmpEvt->_id.$tmpEvt->dateCrea.$tmpEvt->_idUser).$RL.//Idem old md5Id()
						'SEQUENCE:0'.$RL.
						'STATUS:CONFIRMED'.$RL.
						"CREATED:".self::icalDate($tmpEvt->dateCrea).$RL.
						"LAST-MODIFIED:".self::icalDate($tmpEvt->dateModif ? $tmpEvt->dateModif : $tmpEvt->dateCrea).$RL.
						"DTSTAMP:".self::icalDate(date("Y-m-d H:i:s")).$RL.
						'DTSTART;'.$DTSTART.$RL.
						'DTEND;'.$DTEND.$RL.
						'SUMMARY:'.Txt::clean($tmpEvt->title,"min").$RL;
				//// DESCRIPTION
				if(!empty($tmpEvt->description)){
					$description=Txt::clean($tmpEvt->description,"min");											//Description principale (sans html & co)
					if($tmpEvt->periodLabel()){																		//Ajoute la périodicité
						$periodLabel=str_replace('<br>', '\n', $tmpEvt->periodLabel());								//Remplace les <br> du $periodLabel
						$description.='\n\n'.Txt::clean($periodLabel,"min");										//Ajoute à la description (sans html & co)
					}
					$description=str_replace(['\\', ',', ';', '\\\\n'], ['\\\\', '\,', '\;', '\n'], $description);	//Echappement de caractères : iCal => RFC 5545
					$description=wordwrap($description, 60, "\r\n ", true);											//Wordwrap < 75 caractère max par ligne
					$ICAL.='DESCRIPTION:'.$description.$RL;
				}
				//// CATEGORIES (calendarCategory)
				if(!empty($tmpEvt->_idCat)){
					$calendarCategory=Ctrl::getObj("calendarCategory",$tmpEvt->_idCat);
					$ICAL.='CATEGORIES:'.$calendarCategory->title.$RL;
				}
				//// EVT PERIODIQUES/RÉPÉTÉS
				if(!empty($tmpEvt->periodType)){
					//// Chaque année / mois / jour de semaine
					$RRULE="";
					if($tmpEvt->periodType=="year")			{$RRULE='FREQ=YEARLY;INTERVAL=1';}
					elseif($tmpEvt->periodType=="month")	{$RRULE='FREQ=MONTHLY;INTERVAL=1';}
					elseif($tmpEvt->periodType=="weekDay" && !empty($tmpEvt->periodValues)){
						$tmpBYDAY=str_replace([1,2,3,4,5,6,7], ['MO','TU','WE','TH','FR','SA','SU'], Txt::txt2tab($tmpEvt->periodValues));
						$RRULE='FREQ=WEEKLY;INTERVAL=1;BYDAY='.implode(',',$tmpBYDAY);
					}
					//// Fin de répétition
					if(!empty($tmpEvt->periodDateEnd))  {$RRULE.=';UNTIL='.date("Ymd",strtotime($tmpEvt->periodDateEnd));}
					//// Ajoute la ligne rrule  +  si besoin les dates d'exceptions sur une autre ligne
					if(!empty($RRULE)){
						$ICAL.='RRULE:'.$RRULE.$RL;
						if(!empty($tmpEvt->periodDateExceptions)){
							$periodDateExceptions=Txt::txt2tab(str_replace('-','',$tmpEvt->periodDateExceptions));//ex: "2030-12-31"=>"20301231"
							$ICAL.="EXDATE;VALUE=DATE:".implode(',',$periodDateExceptions).$RL;
						}
					}
				}
				//// FIN DU VEVENT
				$ICAL.='END:VEVENT'.$RL;
			}
			////	FIN DU ICAL
			$ICAL.="END:VCALENDAR";

			////	Enregistre un fichier Ical temporaire et on renvoie son "Path"
			if($tmpFile==true){
				$tmpFilePath=tempnam(File::getTempDir(),"exportIcal".uniqid());
				$fp=fopen($tmpFilePath, "w");
				fwrite($fp,$ICAL);
				fclose($fp);
				return $tmpFilePath;
			}
			////	Download/Affiche directement le fichier .Ical
			else{
				$calendarLabel=(is_object($calendar))  ?  Txt::clean($calendar->title)  :  null;
				$icsFilename='Calendar_'.$calendarLabel.'_'.date("Y-m-d").'.ics';
				header("Content-type: text/calendar; charset=utf-8");
				header("Content-Disposition: inline; filename=".$icsFilename);
				echo $ICAL;
			}
		}
	}

	/********************************************************************************************************
	 * EXPORT .ICAL : FORMATE LA DATE
	 ********************************************************************************************************/
	public static function icalDate($dateTime, $addTimezone=false)
	{
		if(!empty($dateTime)){
			$timestamp=strtotime($dateTime);									//ex:  2030-12-31 23:59:59  > timestamp
			$icalDate=date("Ymd",$timestamp).'T'.date("His",$timestamp);		//ex:  20301231T235959
			if($addTimezone==true)	{return self::$curTimezone.':'.$icalDate;}	//ex:  Europe/Paris:20301231T235959
			else					{return $icalDate.'Z';}						//ex:  20301231T235959Z
		}
	}

	/********************************************************************************************************
	 * EXPORT .ICAL : FORMATE L'HEURE DE LA TIMEZONE
	 ********************************************************************************************************/
	public static function icalHour($addHour)
	{
		$timezone=Tool::$tabTimezones[self::$curTimezone];			//ex:  -5:00 pour NY
		$sign=(substr($timezone,0,1)=="-")  ?  '-'  :  '+';			//signe - ou +
		$hourAbs=intval(str_replace(['-','+',':00'],'',$timezone));	//Heure en absolue
		$hourAbs+=$addHour;											//Ajoute 0/1 heure à $hourTimezone
		if($hourAbs<10)	{$hourAbs='0'.$hourAbs;}					//ex:  05
		return $sign.$hourAbs.'00';									//ex:  -0500
	}
}