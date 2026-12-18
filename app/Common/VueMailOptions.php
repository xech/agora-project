<script>
ready(function(){
	////	Affiche un nouveau champ "specificMails"
	$("#specificMails").on("click",function(){
		$(".specificMailsDiv:hidden:first").fadeIn().find("input").focusAlt();
	});
	////	Controle un champs "specificMails"  :  Notif "email invalide"  +  Class .focusPulsate (pas focusPulsate() sinon on focus en boucle)
	$("input[name='specificMails[]']").on("focusout",function(){
		if($(this).notEmpty() && $(this).isMail()==false){
			notify("<?= Txt::trad("mailInvalid") ?> : "+this.value);
			this.classList.add("focusPulsate");
		}
	});
});
</script>


<style>
#specificMailsPlus			{margin-left:4px; height:20px;}
.specificMailsDiv			{display:none;}
.specificMailsDiv input		{width:300px; max-width:90%;}
</style>


<!--"Masquer les destinataires"-->
<div>
	<img src="app/img/dependent.svg"><input type="checkbox" name="mailOptions[]" value="hideRecipients" id="hideRecipients" <?= in_array("hideRecipients",$mailOptions)?'checked="checked"':null ?> >
	<label for="hideRecipients" <?= Txt::tooltip("MAIL_hideRecipientsTooltip") ?> ><?= Txt::trad("MAIL_hideRecipients") ?></label>
</div>

<!--"Ne pas signer le message"-->
<div>
	<img src="app/img/dependent.svg"><input type="checkbox" name="mailOptions[]" value="noFooter" id="noFooter" <?= in_array("noFooter",$mailOptions)?'checked="checked"':null ?> >
	<label for="noFooter" <?= Txt::tooltip("MAIL_noFooterTooltip") ?> ><?= Txt::trad("MAIL_noFooter") ?></label>
</div>

<!--Options "Mettre mon email en réponse"-->
<?php if(!empty(Ctrl::$curUser->mail)){ ?>
	<div>
		<img src="app/img/dependent.svg"><input type="checkbox" name="mailOptions[]" value="addReplyTo" id="addReplyTo" <?= in_array("addReplyTo",$mailOptions)?'checked="checked"':null ?>>
		<label for="addReplyTo" <?= Txt::tooltip("MAIL_addReplyToTooltip") ?> ><?= Txt::trad("MAIL_addReplyTo") ?></label>
	</div>
<?php } ?>

<!--Option "Ajouter des adresses email"-->
<div id="specificMails" class="link" <?= Txt::tooltip("MAIL_specificMailsTooltip") ?> >
	<img src="app/img/dependent.svg"><img src="app/img/add.svg" id="specificMailsPlus">
	<?= Txt::trad("MAIL_specificMails") ?>
</div>

<!--Champs des mails ajoutés-->
<?php for($cptMail=1; $cptMail<=20; $cptMail++){ ?>
	<div class="specificMailsDiv"><input type="text" name="specificMails[]"></div>
<?php } ?>