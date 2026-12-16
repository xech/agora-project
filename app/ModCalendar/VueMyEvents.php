<style>
#bodyLightbox			{max-width:850px;}
#vSortEvents			{float:right; font-size:0.95rem; margin-block:-20px 30px;}
.vEvtTable				{display:table; width:100%;}
.vEvtRow				{display:table-row;}
.vEvtRow>div			{display:table-cell; padding:5px; text-align:left;}
.vEvtRow>div:last-child	{width:300px;}/*libellé des dates*/
</style>


<div>
	<div class="lightboxTitle">
		<?= Txt::trad("CALENDAR_evtAutor") ?>
	</div>

	<select onchange="location.href='?ctrl=calendar&action=MyEvents&sortEvents='+this.value" id="vSortEvents">
		<option value="dateCrea"><?= Txt::trad("CALENDAR_evtAutorSortCrea") ?>
		<option value="dateBegin" <?= Req::param("sortEvents")=="dateBegin" ? "selected" : null ?>><?= Txt::trad("CALENDAR_evtAutorSortBegin") ?>
	</select>

	<!--LISTE DES EVT-->
	<div class="vEvtTable">
		<?php foreach($myEvents as $tmpEvt){ ?>
		<div class="vEvtRow lineHover" <?= Txt::tooltip($tmpEvt->description) ?>>
			<div><?= $tmpEvt->contextMenu(["launcherPosition"=>"inline"]) ?></div>
			<div><img src="app/img/edit.svg" onclick="lightboxOpen('<?= $tmpEvt->getUrl('edit') ?>')"></div>
			<div onclick="lightboxOpen('<?= $tmpEvt->getUrl('vue') ?>')"><?= $tmpEvt->title ?></div>
			<div><?= $tmpEvt->dateLabel() ?></div>
		</div>
		<?php } ?>
	</div>

	<!--AUCUN EVT-->
	<?php if(empty($myEvents)){echo "<h3>".Txt::trad("CALENDAR_noEvt")."</h3>";} ?>
</div>