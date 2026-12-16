<!--COLORPICKER-->
<script src="app/js/iro.colorpicker.min.js"></script>


<script>
ready(function(){
	/************************************************************************************************************
	 *	CHANGE L'ORDRE D'AFFICHAGE
	 ************************************************************************************************************/
	if(isMobile())	{$(".vCatChangeOrder").hide();}
	else{
		$("#sortableContainer").sortable({
			handle:".vCatChangeOrder",
			placeholder:'vCatChangeOrderShadow',
			axis:"y",
			update:function(){
				let ajaxUrl="index.php?ctrl=object&action=CategoryChangeOrder&objectsTypeId[<?= Req::param("objectType") ?>]=";
				$("input[name='changeOrderIds[]']").each(function(){  ajaxUrl+=this.value+"-";  });
				$.ajax(ajaxUrl).done(function(result){
					if(/true/i.test(result))  {notify("<?= Txt::trad("categoryNotifChangeOrder") ?>","success");}
				});
			}
		});
	}

	/************************************************************************************************************
	 *	AFFICHE LE FORMULAIRE D'ÉDITION : "MODIFIER" / "AJOUTER"
	 ************************************************************************************************************/
	$(".vCatMenuEdit").on("click",function(){
		let curFieldset=$(this).closest("fieldset");
		if($(curFieldset).find("form").isVisible()){
			$(curFieldset).find("form").slideUp();														//Masque le formulaire
			$(curFieldset).find(".vCatHeader>div").show();												//Affiche le header et le menu
		}else{
			$(curFieldset).find("form").slideDown();													//Affiche le formulaire
			$(curFieldset).find(".vCatHeader>div:not(.vCatMenuEdit)").hide(); 							//Masque le header : sauf le bouton "Modifier"/"Ajouter"
			$(curFieldset).find("input[name='title']").focusAlt();										//Focus sur le "title"
			$("fieldset").not(curFieldset).has("form:visible").find(".vCatMenuEdit").trigger("click");	//Ferme les autres formulaires de catégories
		}
	});

	/************************************************************************************************************
	 *	SELECTIONNE "allSpaces"
	 ************************************************************************************************************/
	$("[name='spaceList[]']").on("change",function(){
		let curFieldset=$(this).closest("fieldset");
		if(this.value=="allSpaces" && this.checked==true)	{$(curFieldset).find("[name='spaceList[]']").not(this).prop("checked",false);}			//Déselectionne chaque input (sauf "Tous les espaces")
		else												{$(curFieldset).find("[name='spaceList[]'][value='allSpaces']").prop("checked",false);}	//Déselectionne "Tous les espaces"
	});

	/************************************************************************************************************
	 *	CONTROLE DU FORM
	 ************************************************************************************************************/
	$("form").on("submit",function(){
		if($(this).find("[name='spaceList[]']:checked").length==0){
			notify("<?= Txt::trad("selectSpace") ?>");
			return false;
		}
	});
});
</script>


<style>
#bodyLightbox						{max-width:700px;}
fieldset							{margin-top:35px!important;}/*surcharge*/
.vCatHeader							{display:table; width:100%;}
.vCatHeader>div						{display:table-cell;}
.vCatHeader>div:not(.vCatLabel)		{width:1%; white-space:nowrap;/*Width ajusté*/ padding:0px 10px; text-align:right; vertical-align:middle; cursor:pointer;}
.vCatHeader .vCatLabel				{font-size:1.05rem;}
.vCatHeader .vCatAutor				{text-transform:lowercase; margin-top:5px; opacity:0.8;}
.vCatHeader .vCatMenuAdd			{font-size:1.1rem; text-align:center!important; padding:10px!important; cursor:pointer;}
form								{display:none;}/*masque par défaut*/
form input[name='title']			{width:300px; color:white; margin-right:5px; border:none!important;}
form .vCatColorpicker				{width:30px!important; height:30px!important;}
form textarea[name='description']	{width:100%; margin-top:15px;}
.vSpaceList							{margin-top:15px; max-height:150px; overflow-y:auto;}
.vSpaceList>div						{display:inline-block; width:300px; margin:3px;}
.vAllSpaces							{font-weight:bold;}
.submitButton						{margin-block:20px 10px;}/*surcharge du button*/
.vCatChangeOrderShadow				{height:50px; opacity:0.5;}/*surcharge*/

/*****    RESPONSIVE SMALL*/
@media screen and (max-width:499px){
	.vCatHeader, .vCatHeader>div, .vSpaceList>div	{display:block; margin-bottom:10px;}
}
</style>


<div>
	<!--TITRE DU LIGHTBOX-->
	<div class="lightboxTitle">
		<img src="app/img/categories.svg">&nbsp; <?= Txt::trad($tradModulePrefix."_CAT_editTitle") ?>
		<div class="lightboxTitleDetail"><?= Txt::trad($tradModulePrefix."_CAT_editInfo") ?></div>
	</div>
	
	
	<!--LISTE DES CATEGORIES-->
	<?php
	foreach($categoriesList as $catKey=>$cat){
		if(($catKey==array_key_first($categoriesList)))	{echo '<div id="sortableContainer">';}	//Début du block "sortable"
		elseif($cat->_id==0)							{echo '</div>';}						//Fin du block "sortable" (avant la nouvelle nouvelle cat)
	?>
		<fieldset>

			<!--HEADER-->
			<div class="vCatHeader">
				<!--"MODIFIER"-->
				<?php if($cat->isNew()==false && $cat->editRight()==true){ ?>
					<!--LIBELLE / AUTEUR-->
					<div class="vCatLabel" <?= Txt::tooltip($cat->description) ?> >
						<div><?= $cat->getLabel() ?></div>
						<div class="vCatAutor"><?= Txt::trad("createdBy").' '.$cat->autorLabel() ?></div>
					</div>
					<!--"MODIFIER" / "SUPPRIMER" / SORT-->
					<div class="vCatMenuEdit"><img src="app/img/edit.svg"> <?= Txt::trad("modify") ?></div>
					<div onclick="confirmDelete('<?= $cat->getUrl('delete') ?>')"><img src="app/img/delete.svg"> <?= Txt::trad("delete") ?></div>
					<?php if(Ctrl::$curUser->isGeneralAdmin()){ ?>
						<div class="vCatChangeOrder" <?= Txt::tooltip("changeOrder") ?> ><img src="app/img/verticalMove.svg"><input type="hidden" name="changeOrderIds[]" value="<?= $cat->_id ?>"></div>
					<?php } ?>
				<!--"AJOUTER"-->
				<?php }elseif($cat->isNew()){ ?>
					<div class="vCatMenuEdit vCatMenuAdd">
						<img src="app/img/addBlue.svg">&nbsp; <?= Txt::trad($tradModulePrefix."_CAT_editAdd") ?>
					</div>
				<?php } ?>
			</div>


			<!--FORMULAIRE-->
			<form action="index.php" method="post" id="form<?= $cat->typeId ?>">
				<!--TITLE-->
				<input type="text" name="title" value="<?= $cat->title ?>" id="titleInput<?= $cat->_id ?>" placeholder="<?= Txt::trad("title") ?>" style="background:<?= $cat->color ?>" required>

				<!--COLORPICKER-->
				<img src="app/img/colors.svg" class="menuContextLaunch vCatColorpicker" for="colorPickerDiv<?= $cat->_id ?>">
				<input type="hidden" name="color" value="<?= $cat->color ?>">
				<div class="menuContext" id="colorPickerDiv<?= $cat->_id ?>">
					<div id="colorPickerMenu<?= $cat->_id ?>"></div>
					<script>
					new iro.ColorPicker("#colorPickerMenu<?= $cat->_id ?>", {width:150, color:"<?= $cat->color ?>"}).on("color:change", function(color){
						$("#form<?= $cat->typeId ?> input[name='title']").css("background",color.hexString);	//background du "title"
						$("#form<?= $cat->typeId ?> input[name='color']").val(color.hexString);				//input "hidden"
					});
					</script>
				</div>

				<!--DESCRIPTION-->
				<textarea name="description" placeholder="<?= Txt::trad("description") ?>"><?= $cat->description ?></textarea>

				<!--LISTE DES ESPACES-->
				<div class="vSpaceList">
					<?php foreach($spaceList as $space){ ?>
						<div>
							<input type="checkbox" name="spaceList[]" value="<?= $space->_id ?>" id="<?= $cat->typeId.'box'.$space->typeId ?>"  <?= in_array($space->_id,$cat->spaceIds)?'checked':null ?>>
							<label for="<?= $cat->typeId.'box'.$space->typeId ?>"  <?= Txt::tooltip(Txt::trad("visibleOnSpace").' : '.$space->name) ?> ><?= $space->name ?></label>
						</div>
					<?php } ?>

					<!--"TOUS LES ESPACES" (Admin général)-->
					<?php if(Ctrl::$curUser->isGeneralAdmin()){ ?>
						<div class="vAllSpaces">
							<input type="checkbox" name="spaceList[]" value="allSpaces" id="<?= $cat->typeId.'boxAll' ?>" <?= empty($cat->_idSpaces)?'checked':null ?>>
							<label for="<?= $cat->typeId.'boxAll' ?>"><?= Txt::trad("visibleAllSpaces") ?></label>
						</div>
					<?php } ?>
				</div>

				<!--SUBMIT BUTTON-->
				<input type="hidden" name="objectType" value="<?= Req::param("objectType") ?>">
				<input type="hidden" name="typeId" value="<?= $cat->typeId ?>">
				<?= Tool::submitButton() ?>
			</form>

		</fieldset>
	<?php } ?>

</div>