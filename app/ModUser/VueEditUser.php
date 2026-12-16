<script>
////	INIT
ready(function(){
	////	Modif du login
	$("input[name='login']").on("focusout keyup",function(event){
		if($(this).isMail())	{$("#mailLloginNotif").slideUp();  $("input[name='mail']").val(this.value);}	//Login mail : préremplit le champ "email"
		else					{$("#mailLloginNotif").slideDown();}											//Sinon on affiche "utilisez un email comme login"
	}).trigger("focusout");
});

////	Controle spécifique du formulaire (cf. "VueObjMenuEdit.php")
function formControl(){
	return new Promise((resolve)=>{
		//// Vérif de base
		if($("input[name='login']").isEmpty())													{resolve(false);  notify("<?= Txt::trad("specifyLogin") ?>");}//Login obligatoire
		if($("[name='password']").notEmpty() && $("[name='password']").isPassword()==false)		{resolve(false);  notify("<?= Txt::trad("passwordRequiredChars") ?>");}//Password invalide
		//// Vérif si le Login email est identique à l'email
		if($("input[name='login']").isMail()  &&  $("input[name='mail']").isMail()  &&  $("input[name='mail']").val()!=$("input[name='login']").val())
			{resolve(false);  notify("<?= Txt::trad("USER_loginAndMailDifferent") ?>");}
		//// Verif Ajax finale : un compte existe déjà avec le même login ?
		$.ajax("index.php?ctrl=user&action=loginExists&mail="+encodeURIComponent($("input[name='login']").val())+"&_idUserIgnore=<?= $curObj->_id ?>").done(function(result){
			if(/true/i.test(result))	{resolve(false);  notify("<?= Txt::trad("USER_loginExists") ?>");}
			else						{resolve(true);}
		});
	});
}
</script>


<style>
.infos	{margin-block:8px;}/*surcharge*/
</style>


<form action="index.php" method="post" id="mainForm" enctype="multipart/form-data">

	<!--TITRE DE LIGHTBOX-->
	<?= $curObj->lightboxTitle("USER_addUser") ?>

	<!--IMAGE-->
	<div class="objField">
		<div><?= $curObj->isProfileImg()  ?  "<div class='personImgDiv'>".$curObj->profileImg()."</div>"  :  "<img src='app/img/user.svg'> ".Txt::trad("pictureProfil") ?></div>
		<div><?= $curObj->menuProfileImg() ?></div>
	</div>

	<hr><!--SEPARATE-->

	<!--LOGIN-->
	<div class="objField">
		<div><?= Txt::trad("mailLlogin") ?></div>
		<div><input type="text" name="login" value="<?= $curObj->login ?>"><span class="infos" id="mailLloginNotif"><?= Txt::trad("mailLloginNotif") ?></span></div>
	</div>

	<!--PASSWORD-->
	<div class="objField">
		<div><?= Txt::trad("password") ?></div>
		<div><?= Tool::inputPassword("password",$curObj->isNew()) ?></div>
	</div>

	<!--DOUBLE AUTHENTIFICATION-->
	<?php if($curObj->dblAuthAvailable()){ ?>
	<div class="objField" <?= Txt::tooltip("USER_dblAuthEnabledTooltip") ?>>
		<div><label for="dblAuthEnabled"><img src="app/img/keys.svg"><?= Txt::trad("USER_dblAuthEnabled") ?></label></div>
		<div><input type="checkbox" name="dblAuthEnabled" id="dblAuthEnabled" value="1" <?= !empty($curObj->dblAuthEnabled)?'checked':null ?> ></div>
	</div>
	<?php } ?>

	<hr><!--SEPARATE-->

	<!-- CHAMPS PRINCIPAUX !-->
	<?= $curObj->getFields("edit") ?>

	<hr><!--SEPARATE-->

	<!--ESPACE DE CONNEXION-->
	<?php if(count($curObj->spaceList())>0){ ?>
	<div class="objField">
		<div><img src="app/img/space.svg"><?= Txt::trad("USER_connectionSpace") ?></div>
		<div><select name="connectionSpace" id="connectionSpace"><?php foreach($curObj->spaceList() as $tmpSpace)  {echo "<option value='".$tmpSpace->_id."' ".($tmpSpace->_id==$curObj->connectionSpace?'selected':null).">".$tmpSpace->name."</option>";} ?></select></div>
	</div>
	<?php } ?>

	<!--LANGUE DE L'USER-->
	<div class="objField">
		<div><img src="app/img/earth.svg"><?= Txt::trad("USER_langs") ?></div>
		<div><?= MdlUser::selectTrad("user",$curObj->lang) ?></div>
	</div>

	<!--NOTIF MAIL DE CREATION D'USER-->
	<?php if(empty($curObj->_id) && Tool::mailEnabled()){ ?>
	<div class="objField">
		<div><label for="notifMail"><img src="app/img/mail.svg"><?= Txt::trad("EDIT_notifMail2") ?></label></div>
		<div><input type="checkbox" name="notifMail" id="notifMail" value="1" checked='checked'></div>
	</div>
	<?php } ?>

	<!--AGENDA PERSO DESACTIVE (ADMIN GENERAL)-->
	<?php if(Ctrl::$curUser->isGeneralAdmin()){ ?>
	<div class="objField" <?= Txt::tooltip("USER_persoCalendarDisabledTooltip") ?>>
		<div><label for="calendarDisabled"><img src="app/img/calendar/icon.svg"> <?= Txt::trad("USER_persoCalendarDisabled") ?></label></div>
		<div><input type="checkbox" name="calendarDisabled" id="calendarDisabled" value="1" <?= !empty($curObj->calendarDisabled)?'checked':null ?> ></div>
	</div>
	<?php } ?>

	<!--ADMIN GENERAL (ADMIN GENERAL, SAUF POUR LUI MEME)-->
	<?php if($curObj->editAdminGeneralRight()){ ?>
	<div class="objField" <?= Txt::tooltip("USER_adminGeneralTooltip") ?>>
		<div><label for="generalAdmin"><img src="app/img/userAdminGeneral.svg"> <?= Txt::trad("USER_adminGeneral") ?></label></div>
		<div><input type="checkbox" name="generalAdmin" id="generalAdmin" value="1" <?= !empty($curObj->generalAdmin)?'checked':null ?>></div>
	</div>
	<?php } ?>

	<hr><!--SEPARATE-->

	<!--USER <=> SPACES (ADMIN GENERAL)-->
	<?php if(Ctrl::$curUser->isGeneralAdmin()){ ?>
	<fieldset>
		<legend><?= Txt::trad("USER_spaceList") ?></legend>
		<!--ENTETE-->
		<div class="spaceAffectLine">
			<div>&nbsp;</div>
			<div><img src="app/img/user.svg"> <?= Txt::trad("SPACE_user") ?></div>
			<div><img src="app/img/userAdmin.svg"> <?= Txt::trad("SPACE_admin") ?></div>
		</div>
		<!--LISTE DES ESPACES (cf app.js)-->
		<?php
		foreach($spaceList as $tmpSpace){
			$inputAttr_1=$inputAttr_2=$tootipAllUsers=null;
			if($tmpSpace->accessRightUser($curObj)==2)										{$inputAttr_2=" checked";}															//Admin checked
			if($tmpSpace->allUsersAffected() || $tmpSpace->accessRightUser($curObj)==1)		{$inputAttr_1=" checked";}															//User checked
			if($tmpSpace->allUsersAffected())   											{$inputAttr_1.=" disabled";  $tootipAllUsers=Txt::tooltip("USER_allUsersOnSpace");}	//Tous les users affectés à l'espace
		?>
			<div class="spaceAffectLine lineHover">
				<div class="spaceAffectLabel" <?= $tootipAllUsers ?>><?= $tmpSpace->getLabel() ?></div>
				<div class="spaceAffectBox" <?= Txt::tooltip("SPACE_userTooltip") ?>> <input type="checkbox" name="spaceAffect[]" value="<?= $tmpSpace->_id ?>_1" <?= $inputAttr_1 ?> ></div>
				<div class="spaceAffectBox" <?= Txt::tooltip("SPACE_adminTooltip") ?>><input type="checkbox" name="spaceAffect[]" value="<?= $tmpSpace->_id ?>_2" <?= $inputAttr_2 ?> ></div>
			</div>
		<?php } ?>
	</fieldset>
	<?php } ?>

	<!--MENU D'EDITION & VALIDATION DU FORM-->
	<?= $curObj->editMenuSubmit() ?>
</form>