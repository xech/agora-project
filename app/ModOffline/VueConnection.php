<script>
ready(function(){
	/**********************************************************************************************************
	 *	INIT L'AFFICHAGE
	 **********************************************************************************************************/
    $("<?= empty($defaultLogin)?'#connectLogin':'#connectPassword' ?>").focusAlt();					//Focus sur l'input du login ou password
	$("#connectLogin").on("input change keyup",function(){  this.value=this.value.trim();  });		//Trim sur le connectLogin
	<?php if(Req::isParam("notify") && in_array("NOTIF_identification",Req::param("notify"))){ ?>	//Pulsate "passwordResetLabel" si l'authentification est erronée
		$("#passwordResetLabel").addClass("linkSelect").pulsate(5);
	<?php } ?>

	/**********************************************************************************************************
	 *	CONTROLE L'EMAIL DE RESET DU PASSWORD
	 **********************************************************************************************************/
	$("#passwordResetFormSendmail").on("submit",function(){
		if($(this).find("[name='passwordResetMail']").isMail()==false)   {notify("<?= Txt::trad("mailInvalid") ?>");  return false;}
	});

	/**********************************************************************************************************
	 *	FORMULAIRE DE RESET DU PASSWORD ET FORMULAIRE DE VALIDATION D'INVIT. : CONTROLE DES CHAMPS "PASSWORD"
	 **********************************************************************************************************/
	$("#passwordResetFormUpdate, #invitationPasswordForm").on("submit",function(){
		if($(this).find("[name='newPassword']").isPassword()==false)   {notify("<?= Txt::trad("passwordRequiredChars"); ?>");  return false;}//Password invalide
	});

	/**********************************************************************************************************
	 *	ESPACE PUBLIQUE :  AFFICHE LE FORMULAIRE DU PASSWORD  ||  ACCÈS DIRECT
	 **********************************************************************************************************/
	$(".publicSpaceOption").click(function(){
		if(this.getAttribute("data-has-password")==="true"){
			$("#spaceNamePublic").html(this.getAttribute("data-space-name"));
			$("#idSpacePublic").val(this.getAttribute("data-idspace"));
			Fancybox.show([{type:"inline",src:"#publicSpaceForm"}]);
		}else{
			let objUrl=encodeURIComponent($("#objUrlExternal").val());
			redir("index.php?_idSpaceAccess="+this.getAttribute("data-idspace")+"&objUrl="+objUrl);
		}
	});

	/**********************************************************************************************************
	 *	ESPACE PUBLIQUE : CONTROLE DU PASSWORD VIA AJAX
	 **********************************************************************************************************/
	$("#publicSpaceForm").on("submit",function(event){
		event.preventDefault();
		let idSpacePublic=$("#idSpacePublic").val();																							//idSpace
		let password=encodeURIComponent($("[name='publicSpacePassword']").val());																//space password
		let objUrl=encodeURIComponent($("#objUrlExternal").val());																				//Url de l'objet
		$.ajax("index.php?action=PublicSpacePasswordControl&idSpacePublic="+idSpacePublic+"&passwordControl="+password).done(function(result){	//Controle Ajax du password (pas '_idSpaceAccess=' dans l'URL!)
			if(/passwordOK/i.test(result))	{redir("index.php?_idSpaceAccess="+idSpacePublic+"&password="+password+"&objUrl="+objUrl);}			//Redir vers l'espace demandé
			else							{notify("<?= Txt::trad("publicSpacePasswordError") ?>");}											//Notif d'erreur de password
		});
	});
});
</script>


<style>
#headerBar>div:first-child			{text-align:center!important;}/*surcharge*/
#pageCenter							{margin-top:100px;}
.miscContainer						{margin-bottom:20px; width:500px; padding:30px 20px; border-radius:12px!important; text-align:center;}/*surcharge*/
.miscContainer button>img			{margin-right:10px;}
.miscContainer hr					{margin:30px 0px;}
#customLogo							{background-color:rgba(250, 250, 250, 40%); padding:10px;}
#customLogo img						{max-width:100%; max-height:180px;}
#publicSpaceTab						{display:inline-table;} 
#publicSpaceTab>div					{display:table-cell; text-align:left; line-height:25px;}
#publicSpaceTab>div:first-child		{width:45%; text-align:right;}
.publicSpaceOption					{margin:0px; padding:0px 10px;}/*surchage .option*/
.connectOptions						{display:inline-table;}
.connectOptions>div					{display:table-cell; padding:20px 10px; line-height:26px;}
.g_id_signin						{margin-inline:auto; margin-top:40px; width:330px;}/*width idem "data-width" */

/*****    RESPONSIVE LARGE*/
@media screen and (max-width:1199px){
	.miscContainer							{width:auto;}
	.miscContainer							{margin-bottom:30px; padding:30px;}/*surcharge*/
	#publicSpaceTab, #publicSpaceTab>div	{display:block; width:100%!important; text-align:left!important;}
	.publicSpaceOption						{padding-left:40px; margin-top:10px;}
	.connectOptions, .connectOptions>div	{display:block;}
	.connectOptions>div						{font-size:0.9rem;}
}
</style>


<div id="headerBar">
	<div><?= ucfirst(Ctrl::$agora->name).(!empty(Ctrl::$agora->description)?' - '.Txt::reduce(Ctrl::$agora->description):null) ?></div>
</div>


<div id="pageCenter">

	<!--LOGO CUSTOM-->
	<?php if(Ctrl::$agora->pathLogoConnect()) { ?>
		<div id="customLogo" class="miscContainer"><img src="<?= Ctrl::$agora->pathLogoConnect() ?>"></div>
	<?php } ?>

	<!--CONNEXION A UN ESPACE PUBLIC (INVITE)-->
	<?php if(!empty($objPublicSpaces)){ ?>
	<div class="miscContainer">
		<div id="publicSpaceTab">
			<div><img src="app/img/earth.svg"> <?= Txt::trad("guestAccess") ?> :</div>
			<div>
				<?php foreach($objPublicSpaces as $tmpSpace){ ?>
					<div class="option publicSpaceOption" data-idspace="<?= $tmpSpace->_id ?>" data-space-name="<?= $tmpSpace->name ?>" data-has-password="<?= $tmpSpace->password?'true':'false' ?>" <?= Txt::tooltip(Txt::trad("guestAccessTooltip").'<br>'.$tmpSpace->description) ?> ><?= $tmpSpace->name ?></div>
				<?php } ?>
			</div>
		</div>
	</div>
	<form id="publicSpaceForm" class="lightboxInline">
		<div class="lightboxTitle"><?= Txt::trad("guestAccess") ?> : <span id="spaceNamePublic"></span></div>
		<input type="hidden" name="_idSpaceAccess" id="idSpacePublic">
		<?= Tool::inputPassword("publicSpacePassword",true).Tool::submitButton("validate",false) ?>
	</form>
	<?php }  ?>


	<div class="miscContainer">

		<!--FORMULAIRE D'AUTHENTIFICATION-->
		<form action="index.php" method="post" class="connectForm">
			<input type="text" name="connectLogin" value="<?= $defaultLogin ?>" id="connectLogin" placeholder="<?= Txt::trad("mailLlogin") ?>" <?= Txt::tooltip("mailLlogin") ?>  <?= Tool::inputLoginAttr() ?> >
			<?= Tool::inputPassword("connectPassword",true,true).Tool::submitButton("connect") ?>		<!--input password + bouton validation-->
			<input type="hidden" name="objUrl" value="<?= Req::param("objUrl") ?>" id="objUrlExternal">	<!--accès direct via "getUrlExternal()"-->
			<input type="hidden" name="_idSpaceAccess" value="<?= Req::param("_idSpaceAccess") ?>">		<!--idem-->
			<div class="connectOptions">
				<!--Option "rememberMe"  +  Affiche le formulaire "passwordReset"-->
				<div><input type="checkbox" name="rememberMe" value="1" id="boxRememberMe" checked>&nbsp;<label for="boxRememberMe" <?= Txt::tooltip("connectAutoTooltip") ?> ><?= Txt::trad("connectAuto") ?></label></div>
				<div><a data-fancybox="inline" data-src="#passwordResetFormSendmail" id="passwordResetLabel"><?= Txt::trad("passwordReset") ?></a></div>
			</div>
		</form>

		<!--RESET DU PASSWORD -> ETAPE 1 : FORMULAIRE D'ENVOI DE L'EMAIL-->
		<form action="index.php" method="post" id="passwordResetFormSendmail" class="lightboxInline">
			<div class="lightboxTitle"><?= Txt::trad("passwordResetYourMail") ?></div>
			<input type="text" name="passwordResetMail" placeholder="<?= Txt::trad("mail") ?>" required>
			<input type="hidden" name="passwordResetSendMail" value="1">
			<?= Tool::submitButton("send",false) ?>
		</form>

		<!--RESET DU PASSWORD -> ETAPE 2 : FORMULAIRE DE MODIF DU PASSWORD-->
		<?php if(!empty($passwordResetFormUpdate)){ ?>
			<form action="index.php" method="post" id="passwordResetFormUpdate" class="lightboxInline">
				<div class="lightboxTitle"><?= Txt::trad("passwordModif") ?></div>
				<?= Tool::inputPassword("newPassword",true).Tool::submitButton("validate",false) ?>				<!--input password + bouton validation-->
				<input type="hidden" name="passwordResetMail" value="<?= Req::param("passwordResetMail") ?>">	<!--email du reset-->
				<input type="hidden" name="passwordResetId" value="<?= Req::param("passwordResetId") ?>">		<!--ID de vérif-->
				<input type="hidden" name="connectLogin" value="<?= Req::param("passwordResetMail") ?>">		<!--pour le pré-remplissage après reset-->
			</form>
			<!--Affiche le formulaire-->
			<div data-fancybox="inline" data-src="#passwordResetFormUpdate"><b><?= Txt::trad("passwordModif") ?></b></div>
			<script> ready(function(){ Fancybox.show([{type:"inline",src:"#passwordResetFormUpdate"}]); }); </script><!--Affiche le formulaire-->
		<?php } ?>

		<!--DOUBLE AUTHENTIFICATION-->
		<?php if(!empty($dblAuthForm)){ ?>
			<form action="index.php" method="post" id="dblAuthForm" class="lightboxInline">
				<div class="lightboxTitle"><?= Txt::trad("USER_dblAuthFormTitle").'&nbsp; '.$_SESSION['dblAuthUserLogin'] ?></div>
				<input type="text" name="dblAuthCode" required>
				<input type="hidden" name="dblAuthToken" value="<?= $_SESSION['dblAuthToken'] ?>">
				<input type="hidden" name="dblAuthUserId" value="<?= $_SESSION['dblAuthUserId'] ?>">
				<input type="hidden" name="dblAuthUserLogin" value="<?= $_SESSION['dblAuthUserLogin'] ?>">
				<input type="hidden" name="rememberMe" value="<?= $_SESSION['dblAuthRememberMe'] ?>">
				<?= Tool::submitButton("validate") ?>
			</form>
			<!--Affiche le formulaire-->
			<div><a data-fancybox="inline" data-src="#dblAuthForm"><b><?= Txt::trad("USER_dblAuthMailSubject") ?></b></a></div>
			<script> ready(function(){ Fancybox.show([{type:"inline",src:"#dblAuthForm"}]); }); </script>
		<?php } ?>
	
		<!--VALIDATION D'INVITATION : FORMULAIRE D'INITIALISATION DU PASSWORD-->
		<?php if(Req::isParam("_idInvitation") && Req::isParam("newPassword")==false){ ?>
			<form action="index.php" method="post" id="invitationPasswordForm" class="lightboxInline">
				<div class="lightboxTitle"><?= Txt::trad("USER_invitPassword2") ?></div>
				<input type="hidden" name="mail" value="<?= Req::param("mail") ?>">						<!--Affichage initial-->
				<input type="hidden" name="_idInvitation" value="<?= Req::param("_idInvitation") ?>">	<!--ID de vérif-->
				<?= Tool::inputPassword("newPassword",true).Tool::submitButton("validate",false) ?>
			</form>
			<!--Affiche le formulaire-->
			<div><a data-fancybox="inline" data-src="#invitationPasswordForm"><b><?= Txt::trad("USER_invitPassword") ?></b></a></div>
			<script> ready(function(){ Fancybox.show([{type:"inline",src:"#invitationPasswordForm"}]); }); </script>
		<?php } ?>

		<!--CONNEXION VIA GOOGLE OAUTH-->
		<?php if(Ctrl::$agora->gOAuthEnabled()){ ?>
			<script src="https://accounts.google.com/gsi/client" async defer></script>	<!--Charge la librairie Google Oauth-->
			<script src="app/js/jwt-decode.js"></script>								<!--Charge le décodeur JSON Web Token (JWT)-->
			<script>
			////	Callback pour traiter l'appel à Google Oauth
			function gOAuthResponse(response){
				const jsonResponse=jwt_decode(response.credential);																		//Décode le JSON Web Token
				$.ajax("index.php?action=gOAuthControl&credential="+response.credential).done(function(ajaxResult){						//Controle Ajax de la connexion de l'user
					if(/userAuthenticated/i.test(ajaxResult))	{redir("index.php");}													//User connecté : recharge la page courante
					else										{notify(jsonResponse.email+" <?= Txt::trad("gOAuthUserUnknown") ?>");}	//Notif d'erreur
				});
			}
			</script>
			<div>
				<div class="g_id_signin" data-shape="circle" data-width="330" <?= Txt::tooltip("AGORA_gOAuth") ?>></div>										<!--Bouton Google OAuth-->
				<div id="g_id_onload" data-client_id="<?= Ctrl::$agora->gIdentityClientId ?>" data-callback="gOAuthResponse" data-auto_prompt="false"></div>	<!--Div pour charger l'API-->
			</div>
		<?php } ?>
	
		<!--INSCRIPTION D'USER  ||  SWITCH D'ESPACE-->
		<?php if(!empty($isUserInscription) || Req::connectSpaceSwitch()){ ?>
			<hr>
			<div class="connectForm">
				<!--INSCRIPTION D'USER-->
				<?php if(!empty($isUserInscription)){ ?>
					<button onclick="lightboxOpen('index.php?action=userInscription')" <?= Txt::tooltip("userInscriptionTooltip") ?> ><img src="app/img/subscribe.svg"><?= Txt::trad("userInscription") ?></button>
				<?php } ?>
				<!--SWITCH D'ESPACE-->
				<?php if(Req::connectSpaceSwitch()){ ?>
					<button onclick="redir('<?= Req::connectSpaceSwitchUrl() ?>')" <?=  Txt::tooltip("connectSpaceSwitchTooltip") ?>>
						<img src="app/img/switch.svg"><?= Txt::trad("connectSpaceSwitch") ?>
					</button>
				<?php } ?>
			</div>
		<?php } ?>
	</div>
</div>