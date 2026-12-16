<script>
ready(function(){
	/************************************************************************************************************
	 *	AFFICHE LE FORMULAIRE D'ÉDITION : "MODIFIER" / "AJOUTER"
	 ************************************************************************************************************/
	$(".vGroupMenuEdit").on("click",function(){
		let curFieldset=$(this).closest("fieldset");
		if($(curFieldset).find("form").isVisible()){
			$(curFieldset).find("form").slideUp();															//Masque le formulaire
			$(curFieldset).find(".vGroupHeader>div").show();												//Affiche le header et le menu
		}else{
			$(curFieldset).find("form").slideDown();														//Affiche le formulaire
			$(curFieldset).find(".vGroupHeader>div:not(.vGroupMenuEdit)").hide(); 							//Masque le header : sauf les boutons "Modifier"/"Ajouter"
			$(curFieldset).find("input[name='title']").focusAlt();											//Focus sur le "title"
			$("fieldset").not(curFieldset).has("form:visible").find(".vGroupMenuEdit").trigger("click");	//Ferme les autres formulaires de groupe
		}
	});

	/************************************************************************************************************
	 *	CONTROLE DU FORM
	 ************************************************************************************************************/
	$("form").on("submit",function(){
		if($(this).find("[name='userList[]']:checked").length < 2){
			notify("<?= Txt::trad("notifSelectUsers") ?>");
			return false;
		}
	});
});
</script>


<style>
#bodyLightbox						{max-width:700px;}
fieldset							{margin-top:35px!important;}/*surcharge*/
#labelSpaceName						{margin-left:10px; font-style:italic;}
.vGroupHeader						{display:table; width:100%;}
.vGroupHeader>div					{display:table-cell;}
.vGroupHeader>div:not(.vGroupLabel)	{width:1%; white-space:nowrap;/*Width ajusté*/ padding:0px 10px; text-align:right; vertical-align:middle; cursor:pointer;}
.vGroupHeader .vGroupLabel			{font-size:1.05rem;}
.vGroupHeader .vGroupAutor			{text-transform:lowercase; margin-top:5px; opacity:0.8;}
.vGroupHeader .vGroupMenuAdd		{font-size:1.1rem; text-align:center!important; padding:10px!important; cursor:pointer;}
form								{display:none;}/*masque par défaut*/
input[name='title']					{width:300px;}
.vUserList							{margin-top:15px; max-height:150px; overflow-y:auto;}
.vUserList>div						{display:inline-block; width:30%; margin:3px;}
.submitButton						{margin-block:20px 10px;}/*surcharge du button*/

/*****    RESPONSIVE SMALL*/
@media screen and (max-width:499px){
	.vGroupHeader, .vGroupHeader>div, .vUserList, .vUserList>div	{display:block!important; width:95%!important; text-align:left!important; margin-block:10px!important;}
}
</style>


<div>
	<!--TITRE DE LIGHTBOX-->
	<div class="lightboxTitle">
		<img src="app/img/usersGroup.svg">&nbsp; <span><?= Txt::trad("USER_spaceGroupsEditBis") ?></span><span id="labelSpaceName"><?= Ctrl::$curSpace->name ?></span>
		<div class="lightboxTitleDetail"><?= Txt::trad("USER_groupEditInfo") ?></div>
	</div>

	<!--LISTE DES GROUPES D'UTILISATEURS-->
	<?php foreach($groupList as $group){ ?>
		<fieldset>

			<!--HEADER-->
			<div class="vGroupHeader">
				<!--"MODIFIER"-->
				<?php if($group->isNew()==false){ ?>
					<!--LIBELLE / AUTEUR-->
					<div class="vGroupLabel">
						<div><?= $group->getLabel() ?></div>
						<div class="vGroupAutor"><?= Txt::trad("createdBy").' '.$group->autorLabel() ?></div>
					</div>
					<!--"MODIFIER" / "SUPPRIMER"-->
					<div class="vGroupMenuEdit"><img src="app/img/edit.svg"> <?= Txt::trad("modify") ?></div>
					<div onclick="confirmDelete('<?= $group->getUrl('delete') ?>')"><img src="app/img/delete.svg"> <?= Txt::trad("delete") ?></div>
				<!--"AJOUTER"-->
				<?php }else{ ?>
					<div class="vGroupMenuEdit vGroupMenuAdd">
						<img src="app/img/addBlue.svg">&nbsp; <?= Txt::trad("USER_addGroup") ?>
					</div>
				<?php } ?>
			</div>


			<!--FORMULAIRE-->
			<form action="index.php" method="post">
				<!--TITLE-->
				<input type="text" name="title" value="<?= $group->title ?>" placeholder="<?= Txt::trad("title") ?>" required>

				<!--LISTE DES UTILISATEURS-->
				<div class="vUserList">
					<?php
					foreach($usersList as $user){
						$isChecked=in_array($user->_id,$group->_idUsersTab) ? 'checked' : null;
						$boxId='box_'.$group->typeId.'_'.$user->typeId;
					?>	
						<div class="userListUser">
							<input type="checkbox" name="userList[]" value="<?= $user->_id ?>" <?= $isChecked ?> id="<?= $boxId ?>">
							<label for="<?= $boxId ?>"><?= $user->getLabel() ?></label>
						</div>
					<?php } ?>
				</div>

				<!--SUBMIT BUTTON-->
				<input type="hidden" name="typeId" value="<?= $group->typeId ?>">
				<?= Tool::submitButton() ?>
			</form>
		</fieldset>
	<?php } ?>

</div>