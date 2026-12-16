<script>
ready(function(){
	////	CHANGE L'ICONE DU DOSSIER
	$("select[name='icon']").on("change",function(){
		var iconPath=$("option[value='"+this.value+"']").attr("data-file-path");
		$("#folderIconImg").attr("src",iconPath);
	});

	////	CLICK LA CHECKBOX D'UNE AFFECTATION : CONTROL AJAX DU DROIT D'ACCÈS AU DOSSIER PARENT
	<?php if($curObj->containerObj()->isRootFolder()==false){ ?>
	$("[id^=objectRightBox]").on("change",function(){
		if($(this).prop("checked")){
			var ajaxUrl="index.php?ctrl=object&action=AccessRightParentFolder&typeId=<?= $curObj->containerObj()->typeId ?>&objectRight="+this.value;
			$.ajax({url:ajaxUrl,dataType:"json"}).done(function(result){
				if(result.errorMessage)  {notify(result.errorMessage);}
			});
		}
	});
	<?php } ?>
});

////	Controle spécifique du formulaire (cf. "VueObjMenuEdit.php")
function formControl(){
	return new Promise((resolve)=>{
		var ajaxUrl="index.php?ctrl=object&action=ControlDuplicateName&typeId=<?= $curObj->typeId ?>&controledName="+encodeURIComponent($("input[name='name']").val())+"&typeIdContainer=<?= $curObj->containerObj()->typeId ?>";
		$.ajax(ajaxUrl).done(function(result){
			if(/duplicateName/i.test(result))	{resolve(false);  notify("<?= Txt::trad("NOTIF_duplicateNameFolder") ?>");}//"..le nom existe déjà"
			else								{resolve(true);}
		});
	});
}
</script>


<style>
#folderIcon			{display:table; margin-top:30px;}
#folderIcon>div		{display:table-cell;}
#folderIcon select	{height:80px; margin-left:20px; padding:5px;}
#folderIcon option	{padding:2px;}
#folderIconImg		{width:80px; height:80px;}
</style>


<form action="index.php" method="post" id="mainForm" enctype="multipart/form-data">
	<!--TITRE DE LIGHTBOX-->
	<?= $curObj->lightboxTitle("addFolder") ?>

	<!--NOM & DESCRIPTION-->
	<input type="text" name="name" value="<?= $curObj->name ?>" class="inputTitleName" placeholder="<?= Txt::trad("name") ?>">
	<?= $curObj->descriptionEditor() ?>

	<!--ICONE DU DOSSIER-->
	<div id="folderIcon">
		<div>
			<img src="<?= $curObj->iconPath() ?>" id="folderIconImg">
		</div>
		<div>
			<select name="icon" size="5">
				<?php
				for($cpt=0; $cpt<=19; $cpt++){
					if($cpt>0)	{$iconValue="folder".$cpt.".png";	$iconImg=$iconValue;	$iconLabel="folder ".$cpt;}
					else		{$iconValue=null;					$iconImg="folder.svg";	$iconLabel=Txt::trad("byDefault");}
					$iconSelect=($iconValue==$curObj->icon || ($cpt==0 && empty($curObj->icon)))  ?  "selected"  :  null;
				?>
					<option value="<?= $iconValue ?>" data-file-path="<?= PATH_ICON_FOLDER.$iconImg ?>" <?= $iconSelect ?>><?= $iconLabel ?></option>
				<?php } ?>
			</select>
		</div>
	</div>

	<!--MENU D'EDITION & VALIDATION DU FORM-->
	<?= $curObj->editMenuSubmit() ?>
</form>