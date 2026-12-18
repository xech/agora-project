<script>
/************************************************************************************************************
 *	INIT
 ************************************************************************************************************/
ready(function(){
	////	"Infinite scroll" : Affichage progressif des news et sondages
	$(window).on("scroll",function(){
		//Timeout pour ne pas charger durant le scroll
		if(typeof scrollTimeout!="undefined")  {clearTimeout(scrollTimeout);}//Non cumul de Timeout
		scrollTimeout=setTimeout(function(){
			//Lance l'infinite scroll quand on arrive en fin de page  (hauteur de page < (scrollTop + hauteur de fenêtre + 20px))
			if($(document).height() < ($(window).scrollTop() + windowTopHeight + 20)){
				//Init le chargement
				if(typeof loadMoreNews==="undefined"){
					loadMoreNews=loadMorePolls=true;//Marqueur pour savoir si on doit charger des News/Polls en fin de page
					newsOffset=pollsOffset=1;	//Compteur des blocs de news/polls déjà affichés (offset). Commence à "1" car le bloc "0" est affiché au chargement de page
				}
				//Charge les news suivantes (via ".get()" et non ".ajax")
				if($("#contentNews").isVisible() && loadMoreNews==true){
					$("#contentNews").append('<div class="infiniteScrollLoading"><img src="app/img/loadingLine.svg" class="submitLoadingIcon"></div>');
					$.get("index.php?ctrl=dashboard&action=GetMoreNews&newsOffset="+newsOffset, function(vueNewsList){
						if(vueNewsList.length==0)  {loadMoreNews=false;}//Passe à false si ya plus rien à charger : évite les requêtes inutiles
						else{
							$("#contentNews").append(vueNewsList);	//Affiche les news
							$(".vNewsContainer").fadeIn(500);		//"fadeIn()" car masquées par défaut via .infiniteScrollHidden
							menuContext();							//Update les menus contextuels
							mainTriggers();							//Update les tooltips & Co
							newsOffset++;							//Update le compteur
						}
					});
				}
				//Charge les sondages suivants (via ".get()" et non ".ajax")
				if($("#contentPolls").isVisible() && loadMorePolls==true){
					$("#contentPolls").append('<div class="infiniteScrollLoading"><img src="app/img/loadingLine.svg" class="submitLoadingIcon"></div>');
					$.get("index.php?ctrl=dashboard&action=GetMorePolls&pollsToVoteWithNews=<?= Req::param("pollsToVoteWithNews") ?>&pollsOffset="+pollsOffset, function(vuePollsList){
						if(vuePollsList.length==0)  {loadMorePolls=false;}	//Passe à false si ya plus rien à charger : évite les requêtes inutiles
						else{
							$("#contentPolls").append(vuePollsList);		//Affiche les sondages
							$(".vPollsContainer").fadeIn(500);				//"fadeIn()" car masquées par défaut via .infiniteScrollHidden
							menuContext();									//Update les menus contextuels
							mainTriggers();									//Update les tooltips & Co
							dashboardPollVote();							//Update le "trigger" de vote des sondages
							pollsOffset++;									//Update le compteur
						}
					});
				}
				//Masque si besoin les icones "loading"
				if($(".infiniteScrollLoading").isVisible())  {$(".infiniteScrollLoading").fadeOut(800);}
			}
		},300);
	});

	////	Affichage au chargement : nouveaux "Elems" / sondage "Polls" / "News"
	<?php
	if(Req::isParam("pluginPeriod"))							{echo "dashboardOption('Elems');";}
	elseif(stristr($_SERVER["REQUEST_URI"],"dashboardPoll"))	{echo "dashboardOption('Polls');";}
	else														{echo "dashboardOption('News');";}
	?>

	////	Init le trigger de vote des sondages
	dashboardPollVote();
});

/************************************************************************************************************
 *	MENU ACTUALITÉS / SONDAGES / NOUVEAUX ELEMENTS
 ************************************************************************************************************/
function dashboardOption(menuName)
{
	//Déselectionne tous les menus -> puis sélectionne le menu demandé
	$("#tabMenus .option").removeClass("optionSelect");
	$("#tabMenu"+menuName).addClass("optionSelect");
	//Masque les menus contextuels et les contenus principaux -> puis sélectionne le menu contextuel et le contenu demandé
	$("div[id^=modMenu], #pageContent>div[id^=content]").hide();
	$("#modMenu"+menuName).fadeIn();
	$("#content"+menuName).show();
	//Sourligne le menu demandé
	underMenusLeft="0px";
	if(menuName=="Polls")		{underMenusLeft="33%";}
	else if(menuName=="Elems")	{underMenusLeft="<?= $isPolls==true?'66%':'50%' ?>";}
	$("#underMenus").css("margin-left",underMenusLeft);
}

/************************************************************************************************************
 *	VOTE D'UN SONDAGE
 ************************************************************************************************************/
function dashboardPollVote()
{
	////	VOTE UN SONDAGE
	$("form[id^=pollForm]").on("submit",function(event){
		event.preventDefault();
		//// Controle et Soumission Ajax du formulaire
		if($("#"+this.id+" input[name='pollResponse[]']:checked").length==0)
			{notify("<?= Txt::trad("DASHBOARD_POLLS_noResponseNotif") ?>");}
		//// Valide le vote puis affiche le résultat du sondage
		else{
			$.ajax({url:"index.php?ctrl=dashboard&action=pollVote", data:$(this).serialize(), method:"POST", dataType:"json"}).done(function(result){
				if(result.vuePollResult.length>0){
					$(".vPollContent"+result._idPoll).html(result.vuePollResult);	//Remplace le form. par le résultat du sondage  (au besoin le "toVoteWithNews")
					mainTriggers();													//Update les tooltips & Co
				}
			});
		}
	});
}
</script>


<style>
/*Menu Actualités / Sondages / Nouveaux elements*/
#containerMenus								{margin-bottom:15px; padding:0px 5px; background-color:color-mix(in srgb, var(--bg_container) 90%, transparent); border-radius:var(--border_radius_max);}/*surcharge avec opacity*/
#tabMenus									{width:100%; table-layout:fixed;}/*largeur des cells identiques / fixes*/
#tabMenus :is(.option,.optionSelect)		{border-radius:var(--border_radius_max); text-align:center; padding-block:8px;}
#tabMenus .optionSelect 					{background-color:var(--bg_container)!important; font-weight:bold;}/*surcharge*/
:is(#pageMenu,#tabMenus) .circleNb			{margin-left:5px;}
#contentNews,#contentPolls,#contentElems	{display:none;}/*Masque par défaut les contenus principaux*/
.infiniteScrollHidden						{display:none;}
.infiniteScrollLoading						{text-align:center;}
/*****    RESPONSIVE SMALL*/
@media screen and (max-width:499px){
	#containerMenus							{margin-bottom:20px; padding:0px;}
	#tabMenus								{table-layout:auto;}/*adapte la largeur des cells au contenu*/
	#tabMenus :is(.option,.optionSelect)	{font-size:0.95rem; padding-block:12px;}
	#tabMenus .circleNb						{margin-left:0px;}
}

/*News*/
.vNewsContainer.objContainer			{height:auto!important; padding:15px; padding-right:35px;}/*surcharge de .objContainer : height adapté au contenu*/
.vNewsDescription						{font-weight:normal;}
.vNewsDescription h3					{text-align:center;}/*1ere news par défaut : cf. "INSTALL_dataDashboardNews"*/
.vNewsDescription h4					{font-weight:normal; font-size:1.05rem;}
.vNewsDescription h4 img				{max-width:30px; max-height:25px; margin-inline:10px;}
.vNewsDescription h4:last-child			{margin-bottom:30px;}
.vNewsDetail							{margin-top:20px; text-align:center; vertical-align:middle; line-height:20px;}		/*Détails centrés*/
.vNewsDetail>div						{display:inline-block; margin-inline:10px;}											/*"line-height" : idem max-height des img ci-dessous*/
.vNewsDetail img						{max-height:20px;}																	/*Icones des details (à la une, fichier joint, etc)*/
.vNewsTopNews							{color:#a40;}																		/*texte "Actualité à la une"*/
/*****    RESPONSIVE LARGE*/
@media screen and (max-width:1199px){
	.vNewsDescription h3				{font-size:1.3rem;}									/*New par défaut*/
	.vNewsDescription h4				{font-size:1.05rem; clear:left;}					/*Idem. "clear:left" pour aligner avec l'image float : tester width 500px*/
	.vNewsDescription h4>img			{float:left; margin-left:0px; margin-bottom:30px;}	/*Idem*/
}

/*Sondages*/
#pageMenu .vPollsTitle					{margin-block:20px 10px; font-weight:bold;}
#pageMenu .vPollsContainer ul			{padding-left:10px; margin:0px;}
#pageMenu .submitButton					{margin-block:15px;}
.vPollsContainer.objContainer			{height:auto!important; padding:15px; padding-right:35px;}/*surcharge : height adapté au contenu*/
.vPollsTitle, .vPollsDescription		{text-align:center; margin:15px 0px;}/*Titre et Description*/
#contentPolls .vPollsTitle				{font-size:1.2rem;}/*Titre de l'affichage principal (pas avec les news)*/
.vPollsDescription img					{max-height:400px;}/*Affichage des images dans la description*/
.vPollsContainer ul li					{list-style:none; margin-bottom:20px;}
.vPollsDetails							{margin-top:20px; text-align:center;}
.vPollsDetails>div						{display:inline-block; margin:0px 10px;}
div.vPollsDescription:empty, .vPollsDetails:empty	{display:none;}/*masque les divs non remplis*/
.vPollsResponseFile						{margin-top:8px;}/*cf. MdlDashboardPoll*/
.vPollsResponseFile img					{max-width:300px; max-height:120px; vertical-align:middle;}/*idem*/
.vPollResponseInput .vPollsResponseFile	{margin-left:25px;}
.vPollsContainer button					{width:240px!important;}/*surcharge*/
.vPollsResultBarContainer				{width:90%; margin-top:8px; padding:2px; border-radius:var(--border_radius_min); background:#fafafa;}
.vPollsResultBar						{display:inline-block; min-width:35px; height:28px; line-height:28px; color:#555; text-align:right; padding-right:5px; border-radius:var(--border_radius_min);}
.vPollsResultBar0						{background:linear-gradient(to top, #e5e5e5, #ececec);}
.vPollsResultBar50						{background:linear-gradient(to top, #d8b113, #fcdb57);}
.vPollsResultBar100						{background:linear-gradient(to top, #85cc29, #a6ff33);}
/*****    RESPONSIVE LARGE*/
@media screen and (max-width:1199px){
	.vPollsContainer ul		{padding-left:0px!important;}
	.vPollsDetails>div		{display:block; margin:8px;}
}

/*Nouveaux elements*/
#modMenuElems>div							{padding:5px;}
#contentElems .menuLine						{padding:3px;}
#contentElems .menuIcon						{width:15px;}
#contentElems .menuIcon img					{max-width:15px;}
.vContentElemsModuleLabel					{text-align:center;}
.vContentElemsModuleLabel:not(:first-child)	{margin-top:30px;}
</style>


<div id="pageCenter">
	<div id="pageMenu">
		<div class="miscContainer">

			<!--MENU CONTEXT DES ACTUALITÉS-->
			<div id="modMenuNews">
				<!--AJOUTE UNE NEWS-->
				<?php if(MdlDashboardNews::addRight()){ ?>
				<div class="menuLine forMobileAddElem" onclick="lightboxOpen('<?= MdlDashboardNews::getUrlNew() ?>')">
					<div class="menuIcon"><img src="app/img/addBlue.svg"></div>
					<div><?= Txt::trad("DASHBOARD_addNews") ?></div>
				</div>
				<?php } ?>
				<!--NEWS "OFFLINE"-->
				<div class="menuLine <?= !empty($_SESSION["offlineNews"])?'optionSelect':'option' ?>" <?= Txt::tooltip("DASHBOARD_offlineNewsInfo") ?> >
					<div class="menuIcon"><img src="app/img/archive.svg"></div>
					<div onclick="redir('index.php?ctrl=dashboard&offlineNews=<?= empty($_SESSION['offlineNews'])?'true':'false' ?>')">
						<?= Txt::trad("DASHBOARD_offlineNews").(!empty($offlineNewsNb) ? '<span class="circleNb">'.$offlineNewsNb.'</span>' : null) ?>
					</div>
				</div>
				<hr>
				<!--TRI DES NEWS-->
				<?= MdlDashboardNews::menuSort() ?>
				<!--SONDAGES A VOTER : OPTION "toVoteWithNews"-->
				<?php
				if($isPolls==true){
					foreach($pollsToVoteWithNews as $tmpKey=>$tmpPoll){
				?>
					<hr>
					<div class="vPollsContainer">
						<div class="vPollsTitle" <?= Txt::tooltip($tmpPoll->description) ?> ><?= $tmpPoll->title ?></div>
						<div class="vPollContent<?= $tmpPoll->_id ?>"><?= $tmpPoll->vuePollForm(true) ?></div>
					</div>
				<?php
					}
				}
				?>
			</div>

			<!--MENU CONTEXT DES SONDAGES-->
			<?php if($isPolls==true){ ?>
				<div id="modMenuPolls">
					<!--Ajoute un sondage-->
					<?php if(MdlDashboardPoll::addRight()){ ?>
						<div class="menuLine forMobileAddElem" onclick="lightboxOpen('<?= MdlDashboardPoll::getUrlNew() ?>')">
							<div class="menuIcon"><img src="app/img/addBlue.svg"></div>
							<div><?= Txt::trad("DASHBOARD_POLLS_addPoll") ?></div>
						</div>
					<?php } ?>
					<!--Voir uniquement les sondages votés-->
					<?php if(!empty($pollsVotedNb)){ ?>
						<div class="menuLine <?= $_SESSION["pollsVotedOnly"]==true?'optionSelect':'option' ?>" <?= Txt::tooltip("DASHBOARD_POLLS_onlyVotedInfo") ?> >
							<div class="menuIcon"><img src="app/img/check.svg"></div>
							<div onclick="redir('index.php?ctrl=dashboard&dashboardPoll=true&pollsVotedOnly=<?= $_SESSION['pollsVotedOnly']==true?'false':'true' ?>')">
								<?= Txt::trad("DASHBOARD_POLLS_onlyVoted").(!empty($pollsVotedNb) ? '<span class="circleNb">'.$pollsVotedNb.'</span>' : null) ?>
							</div>
						</div>
					<?php } ?>
					<!--Tri des sondages-->
					<?= MdlDashboardPoll::menuSort("&dashboardPoll=true") ?>
				</div>
			<?php } ?>

			<!--MENU CONTEXT DES NOUVEAUX ELEMENTS-->
			<?php if($showNewElems==true){ ?>
				<div id="modMenuElems"><div><?= Txt::trad("DASHBOARD_plugins") ?> :</div>
				<?php
				foreach($pluginPeriodOptions as $periodValue=>$tmpPeriod){
					$titlePeriod=($periodValue=="day")  ?  Txt::trad("today")  :  Txt::trad("DASHBOARD_pluginsTooltip2")." ".date("d/m/Y",$tmpPeriod["timeBegin"])." ".Txt::trad("and")." ".date("d/m/Y",$tmpPeriod["timeEnd"]);
				?>
					<div <?= Txt::tooltip(Txt::trad("DASHBOARD_pluginsTooltip")." ".$titlePeriod) ?> >
						<input name="pluginPeriod" type="radio" id="radioPeriod<?= $periodValue ?>" <?= $pluginPeriod==$periodValue?'checked="checked"':null ?> onclick="redir('index.php?ctrl=dashboard&pluginPeriod=<?= $periodValue ?>')">
						<label for="radioPeriod<?= $periodValue ?>"><?= Txt::trad("DASHBOARD_plugins_".$periodValue) ?></label>
					</div>
				<?php } ?>
				</div>
			<?php } ?>
		</div>
	</div>


	<div id="pageContent">

		<!--MENU DU DASHBORAD-->
		<?php if($isPolls==true || $showNewElems==true){ ?>
			<div class="miscContainer" id="containerMenus">
				<table id="tabMenus">
					<tr>
						<!--ACTUALITÉS-->
						<td>
							<div class="option" onclick="dashboardOption('News')" id="tabMenuNews">
								<?= Txt::trad("DASHBOARD_menuNews") ?>
							</div>
						</td>
						<!--SONDAGES-->
						<?php if($isPolls==true){ ?>
						<td>
							<div class="option" onclick="dashboardOption('Polls')" id="tabMenuPolls" <?= Txt::tooltip($pollsToVoteNbTooltip) ?>>
								<?= Txt::trad("DASHBOARD_menuPolls") ?>
								<?php if(!empty($pollsToVoteNb)){ ?><span class="circleNb"><?= $pollsToVoteNb ?></span><?php } ?>
							</div>
						</td>
						<?php } ?>
						<!--NOUVEAUX ELEMENTS-->
						<td>
							<div class="option" onclick="dashboardOption('Elems')" id="tabMenuElems">
								<?= Txt::trad("DASHBOARD_menuElems") ?>
								<?php if(!empty($pluginsList)){ ?><span class="circleNb"><?= count($pluginsList) ?></span><?php } ?>
							</div>
						</td>
					</tr>
				</table>
			</div>
		<?php } ?>

		<!--LISTE DES ACTUALITÉS-->
		<div id="contentNews">
			<!--PREMIÈRES NEWS (AVANT INFINITE SCROLL)-->
			<?= $vueNewsListInitial ?>
			<!--AUCUNE NEWS-->
			<?php if(empty($vueNewsListInitial)){ ?><div class="miscContainer emptyContent"><?= Txt::trad("DASHBOARD_noNews") ?></div><?php } ?>
		</div>

		<!--LISTE DES SONDAGES-->
		<?php if($isPolls==true){ ?>
		<div id="contentPolls">
			<!--PREMIERS SONDAGES (AVANT INFINITE SCROLL)-->
			<?= $vuePollsListInitial ?>
			<!--AUCUN SONDAGE-->
			<?php if(empty($vuePollsListInitial)){ ?><div class="miscContainer emptyContent"><?= Txt::trad("DASHBOARD_POLLS_noPolls") ?></div><?php } ?>
		</div>
		<?php } ?>
		
		<!--LISTE DES NOUVEAUX ELEMENTS (PLUGIN)-->
		<?php if($showNewElems==true){ ?>
		<div id="contentElems">
			<div class="miscContainer">
				<!--AFFICHE CHAQUE NOUVEAUTE-->
				<?php foreach($pluginsList as $tmpObj){
					$showModuleLabel=(empty($tmpModuleName) || $tmpModuleName!=$tmpObj::moduleName);
					$tmpModuleName=$tmpObj::moduleName;
					if(isset($tmpObj->dateCrea))  {$tmpObj->pluginTooltip.='<hr>'.Txt::trad("createdBy").' '.$tmpObj->autorDate(true);}
					$tmpObj->pluginTooltipIcon=($tmpObj::isInArbo())  ?  Txt::trad("DASHBOARD_pluginsTooltipRedir")."<hr>".$tmpObj->pluginTooltip  :  $tmpObj->pluginTooltip;//"Afficher l'element dans son dossier"
				?>
					<!--LABEL DU MODULE + HR-->
					<?php if($showModuleLabel==true){ ?>
						<div class="vContentElemsModuleLabel">
							<img src="app/img/<?= $tmpObj::moduleName ?>/icon.svg">&nbsp; <?= Txt::trad(strtoupper($tmpObj::moduleName)."_MODULE_NAME") ?>
							<hr>
						</div>
					<?php } ?>
					<!--AFFICHE LE PLUGIN-->
					<div class="menuLine lineHover">
						<div onclick="<?= $tmpObj->pluginJsIcon ?>" <?= Txt::tooltip($tmpObj->pluginTooltipIcon) ?> class="menuIcon"><img src="app/img/<?= $tmpObj->pluginIcon ?>"></div>
						<div onclick="<?= $tmpObj->pluginJsLabel ?>" <?= Txt::tooltip($tmpObj->pluginTooltip) ?> ><?= $tmpObj->pluginLabel ?></div>
					</div>
				<?php } ?>
				<!--AUCUN NOUVEL ELEMENT-->
				<?php if(empty($pluginsList)){ ?><div class="emptyContent"><?= Txt::trad("DASHBOARD_pluginEmpty") ?></div><?php } ?>
			</div>
		</div>
		<?php } ?>
	
	</div>
</div>