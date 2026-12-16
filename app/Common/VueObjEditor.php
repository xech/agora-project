<?php if($curObj::descriptionEditor==true){ ?>
	<script type="text/javascript" src="app/js/tinymce_8.10.0/tinymce.min.js"></script>
	<script>
	ready(function(){
		/******************************************************************************************
		*	STYLE CSS DU CONTENU DE L'EDITEUR
		*******************************************************************************************/
		let contentStyle=`	.mce-content-body			{margin:12px; font-size:15px; <?= Ctrl::$agora->skin=='black' ? 'background:#2c2c2c;color:#ddd;' : 'background:#fcfcfc;color:#333;' ?>}/*Contenu de l'éditeur*/
							.mce-content-body::before	{padding-left:5px; color:#999999!important;}	/*idem ::placeholder*/
							p							{margin-block:3px;}								/*paragraphes*/
							a							{text-decoration:none;}							/*href*/
							img[src*='svg']				{width:20px; height:20px;}						/*images svg : idem app.css*/
							.attachedFileTag			{max-width:100%;}								/*Image/vidéo/Mp3 inséré dans l'éditeur*/
							video.attachedFileTag		{width:600px; height:400px;}
							audio.attachedFileTag		{width:600px; height:100px;}
							@media screen and (max-width:499px){										/*****    RESPONSIVE SMALL*/
								.mce-content-body	{margin:10px 5px; font-size:18px;}
							}
						`;

		/******************************************************************************************
		*	INIT L'EDITEUR TINYMCE POUR LA DESCRIPTION  (cf "$curObj::descriptionEditor")
		*******************************************************************************************/
		tinymce.init({
			////	parametrage général
			selector: "textarea[name='description']",										//Selecteur du textarea
			license_key: "gpl",																//Licence Key
			placeholder: "<?= Txt::trad("description") ?>",									//Placeholder du textarea (text par défaut)
			language:"<?= Txt::trad("EDITORLANG") ?>",										//Langue du menu de l'éditeur
			skin: "<?= Ctrl::$agora->skin=="black" ? "tinymce-5-dark" : "tinymce-5" ?>",	//Menus de l'editeur
			content_style:contentStyle,														//Style CSS du contenu de l'éditeur
			width: "100%",																	//Largeur de l'éditeur
			min_height:250,																	//Hauteur par défaut de l'éditeur
			convert_urls: false,															//Urls des liens : ne pas les convertir en "relatives"
			menubar: false,																	//Pas de "menubar" en haut de l'éditeur (menu déroulant)
			paste_as_text: true,															//Coller en texte brut (evite les erreurs de code)
			statusbar: false,																//Pas de "statusbar" en bas de l'éditeur
			allow_script_urls: true,														//Autorise l'ajout de js dans les hrefs ("lightboxOpen()" & co)
			browser_spellcheck: true,														//Correcteur orthographique du browser activé
			contextmenu: false,																//Désactive le menu contextuel de l'éditeur : cf. "browser_spellcheck" ci-dessus
			images_upload_handler: imageUploadHandler,										//Gestion du Drag/Drop d'image
			font_size_formats:"80% 100% 120% 140% 160% 180% 200% 220% 240% 260% 280%",		//Liste des "font-size" disponibles
			////	Plugins +  Menubar + Toolbar
			plugins: "preview searchreplace autolink link image media table charmap advlist lists wordcount charmap emoticons autoresize anchor <?= Ctrl::$curUser->isGeneralAdmin() ? "code" : null ?>",
			menubar: "<?= Ctrl::$curUser->isUser() ? "file edit view insert format tools table" : null ?>",//Barre de menu principale
			toolbar: "undo redo bold italic underline forecolor fontsize align bullist numlist outdent indent addMediaFileButton | editorDraft",
			toolbar_mode: "sliding",
			////	Chargement de l'éditeur : parametrages spécifiques
			setup: function(editor){
				////	Met le focus dans l'éditeur ()
				editor.on("init",function(){
					if($("input:focus").length==0 && isTouchDevice()==false)  {editor.focus();}//Focus sur un autre input ? Sur mobile ?
				});
				////	Modif le contenu de l'éditeur
				editor.on("change keyup",function(){
					lightboxResize();					//Resize si besoin le lightbox en fonction du contenu (après "autoresize" : cf. plugin ci-dessus)
					window.top.confirmCloseForm=true;	//Marqueur pour la confirmation de sortie de formulaire
				});
				////	Récup du brouillon/draft (cf. bouton de la "toolbar1")
				var editorDraftHtml="<?= addslashes(str_replace(["\n","\r"],"",$editorDraft)) ?>";//Pas de \n\r car pb avec les images en pièces jointe
				if(editorDraftHtml.length>0){
					editor.ui.registry.addButton("editorDraft",{
						text: "<?= Txt::trad("editorDraft") ?>",
						icon: "restore-draft",
						tooltip: "<?= Txt::trad("editorDraftConfirm") ?>",
						onSetup:function(_){  $("button[data-mce-name='editordraft']").pulsate(3);  },	//Pulsate le bouton "editorDraft" (brouillon) à l'affichage du menu
						onAction:async function(_){														//Click sur "editorDraft" : ajoute le dernier draft à l'éditeur
							if(await confirmAlt("<?= Txt::trad("editorDraftConfirm") ?>"))  {editor.selection.setContent(editorDraftHtml);}
						}
					});
				}
				////	Affiche une image/video/mp3 (fichier joint) dans l'éditeur : cf. "toolbar1" && "VueObjAttachedFile.php"
				if($(".attachedFileInput").exist()){
					editor.ui.registry.addButton("addMediaFileButton",{
						icon: "image",
						tooltip: "<?= Txt::trad("editorFileInsert") ?>",
						onAction:function(_){
							$("[for='objMenuAttachedFile']").trigger("click");											//Affiche le menu des fichiers joints
							let fileInput=$(".attachedFileInput").filter(function(){ return this.value==""; }).first();	//Sélectionne le premier input "attachedFileInput" disponible (empty)
							fileInput.trigger("click").on("change",function(){ attachedFileInsert(this.id); });			//Récupere un fichier (trigger "click"+"change") et l'affiche dans l'editeur
						}
					});
				}
			},
		});
	});

	/******************************************************************************************
	 *	VERIFIE SI LE CONTENU DE L'EDITEUR EST VIDE
	*******************************************************************************************/
	function isEmptyEditor()
	{
		var content=tinymce.activeEditor.getContent();	//Récupère le contenu de l'éditeur
		content=content.replace(/<p>&nbsp;<\/p>/g,"");	//Enlève les paragraphes vides
		return ($.trim(content).length==0);				//Renvoie "true" si l'éditeur est vide
	}

	/******************************************************************************************
	 *	RENVOIE LE CONTENU DE L'EDITEUR  (cf. "editorDraft")
	*******************************************************************************************/
	function editorContent()
	{
		var content=tinymce.activeEditor.getContent();
		if(/attachedFileTagTmp/i.test(content)==false)  {return content;}//Verif s'il ya un fichier temporaire (format "Blob" trop lourd)
	}

	/******************************************************************************************
	 *	VERIFIE SI LE FICHIER PEUT ETRE INSEREES DANS L'EDITEUR : IMG / VIDEO / MP3
	*******************************************************************************************/
	function isType(fileType, fileName)
	{
		if(fileType=="editorInsert")		{var fileTypes=[<?= "'".implode("','",File::fileTypes("editorInsert"))."'" ?>];}	//Images/vidéos/Mp3
		else if(fileType=="editorImage")	{var fileTypes=[<?= "'".implode("','",File::fileTypes("editorImage"))."'" ?>];}		//Images
		else if(fileType=="editorVideo")	{var fileTypes=[<?= "'".implode("','",File::fileTypes("editorVideo"))."'" ?>];}		//Vidéos
		else								{var fileTypes=[];}
		return fileTypes.includes(extension(fileName));
	}

	/***********************************************************************************************
	 *	FICHIER JOINT : INSERE UNE IMAGE/VIDEO/MP3 DANS L'EDITEUR  (cf. "VueObjAttachedFile.php")
	************************************************************************************************/
	function attachedFileInsert(fileId, displayUrl)
	{
		fileId=fileId.toString().replace("attachedFileInput","");					//Id de l'input ou du fichier en Bdd
		let isNewFile=(typeof displayUrl==="undefined");							//Verif si c'est un nouveau fichier
		if(isNewFile==true)  {displayUrl=$("#attachedFileInput"+fileId).val();}		//Nouveau fichier : récupère le path temporaire de l'Input (ex: "C:\FakePath\image.jpg")
		if(isType("editorInsert",displayUrl)==false){								//Verif si c'est une image/vidéo/mp3
			notify("<?= Txt::trad("editorFileInsertNotif") ?>");					//Notif "Merci de sélectionner une image.."
			if(isNewFile==true)  {$("#attachedFileInput"+fileId).val("");}			//Réinit l'input
			return false;
		}
		////	Créé le Tag html du fichier (cf. ".attachedFileTag" du "app.css")
		let tagId= (isNewFile==true)  ?  "attachedFileTagTmp"+fileId  :  "attachedFileTag"+fileId;	//Id de la balise : Temporaire si nouveau fichier ||  Final si fichier dejà sur le serveur
		let tagSrc=(isNewFile==true)  ?  "attachedFileSrcTmp"+fileId  :  displayUrl;				//Src du fichier  : Idem
		if(isType("editorImage",displayUrl))		{var fileTag='<br><br><img   id="'+tagId+'" class="attachedFileTag fancyboxImages" src="'+tagSrc+'"><br><br>';}/*PAS de <p> (cf center) ni de "data-fancybox" (cf HTMLPurifier)*/
		else if(isType("editorVideo",displayUrl))	{var fileTag='<br><br><video id="'+tagId+'" class="attachedFileTag" controls><source src="'+tagSrc+'" type="video/'+extension(displayUrl)+'">HTML5 Video</video><br><br>';}
		else if(isType("mp3",displayUrl))			{var fileTag='<br><br><audio id="'+tagId+'" class="attachedFileTag" controls><source src="'+tagSrc+'" type="audio/mpeg">HTML5 Audio</audio><br><br>';}
		////	Nouvelle image : remplace  src="attachedFileSrcTmpXX"  par le contenu binaire de l'image
		if(isNewFile==true && isType("editorImage",displayUrl)){					//Verif si c'est une nouvelle image
			let reader=new FileReader();											//Créé un nouveau "FileReader" pour récupérer l'image au format "blob"
			reader.readAsDataURL($("#attachedFileInput"+fileId).prop("files")[0]);	//Récupère l'image depuis l'input File : données binaires encodées en base64
			reader.onload=function(){												//Charge la nouvelle image
				fileTag=fileTag.replace(new RegExp(tagSrc,"g"),reader.result);		//Remplace  'attachedFileSrcTmp'+fileId  par le contenu binaire de l'image (toujours via RegExp!)
				tinymce.activeEditor.selection.setContent(fileTag);					//Affiche l'image dans l'éditeur : "imageUploadHandler()" est alors executé
			};
		}
		////	Affiche un fichier déjà enregistré  ||  Nouveau fichier vidéo/mp3
		else  {tinymce.activeEditor.selection.setContent(fileTag);}
	}

	/*********************************************************************************************************************************
	 *	FICHIER JOINT : REMPLACE LE "SRC" TEMPORAIRE AU FORMAT "BLOB", PAR UN ID TEMPORAIRE MODIFIÉ ENSUITE VIA "attachedFileAdd()"
	**********************************************************************************************************************************/
	$("form").on("submit",function(){
		$(tinymce.activeEditor.getBody()).find("[id*=attachedFileTagTmp]").each(function(){	//Récupère le contenu de l'éditeur : parcourt les balises avec un Id "attachedFileTagTmp"
			let fileSrcTmp=this.id.replace("attachedFileTagTmp","attachedFileSrcTmp");		//Init le src du fichier temporaire, à partir de son Id  (ex: "attachedFileTagTmpXX" -> "attachedFileSrcTmpXX")
			$(this).attr("src",fileSrcTmp);													//Remplace le "src" des <img>
			$(this).find("source").attr("src",fileSrcTmp);									//Remplace le "src" des <source> video/audio
		});
	});

	/******************************************************************************************
	 *	FICHIER JOINT : AJOUTE VIA DRAG-DROP DANS L'ÉDITEUR  (charger avant "tinymce.init")
	*******************************************************************************************/
	const imageUploadHandler = (blobInfo, progress) => new Promise((resolve, reject) => {
		let fileName=blobInfo.blob().name;																				//Récupère le fileName du fichier "dropped"
		if(fileName!=undefined && isType("editorImage",fileName)){														//Affiche un nouvel "attachedFileInput" et y ajoute les datas de l'image
			$("[for='objMenuAttachedFile']").trigger("click");															//Affiche le menu des fichiers joints (cf. "VueObjAttachedFile.php")
			var fileInput=$(".attachedFileInput").filter(function(){ return this.value==""; }).first();					//Sélectionne le premier "attachedFileInput" disponible
			const tmpFile=new File([blobInfo.blob()], fileName, {type:blobInfo.blob().type, lastModified:new Date()});	//Créé un objet Javascript "File" dans lequel on ajoute le contenu du fichier
			const dataTransfer=new DataTransfer();																		//Créé un objet Javascript "DataTransfer"
			dataTransfer.items.add(tmpFile);																			//Ajoute l'objet "File" dans l'objet "DataTransfer"
			fileInput[0].files=dataTransfer.files;																		//Ajoute l'objet "DataTransfer" dans l'input File
			////	Recréé la balise <img>
			$(tinymce.activeEditor.getBody()).find("[src*='"+blobInfo.blobUri()+"']").remove();							//Supprime la balise par défaut de l'image copiée/collée (sélectionne en fonction de son "src")
			attachedFileInsert(fileInput[0].id);																		//Recréé la balise de l'image formaté avec "attachedFileTagTmp" and Co (ex d'Id: "attachedFileInput55" => 55)
		}
	});
	</script>
<?php } ?>



<!--TEXTAREA/DESCRIPTION : LABEL TOOGLE-->
<?php if($toggleButton==true){ ?>
	<div class="textareaToogle" onclick="$('.textareaDiv').slideToggle()">
		<img src="app/img/description.svg"> <label><?= Txt::trad("description") ?> <img src="app/img/arrowDown.svg"></label>
	</div>
<?php } ?>

<!--TEXTAREA/DESCRIPTION : FIELD-->
<div class="textareaDiv">
	<textarea name="description" placeholder="<?= Txt::trad("description") ?>"><?= $curObj->description ?></textarea>
</div>