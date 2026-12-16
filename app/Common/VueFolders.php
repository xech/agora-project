
<!--AFFICHE CHAQUE DOSSIERS DE LA VUE-->
<?php
foreach($foldersList as $tmpFolder){
	$redir=' onclick="redir(\''.$tmpFolder->getUrl().'\')" ';
	$tooltip=Txt::tooltip($tmpFolder->name.'<hr>'.$tmpFolder->description);
?>
	<?= $tmpFolder->divContainer("objContainerFolder") ?>
		<div class="objContainerTab">
			<div class="objIcon" <?= $tooltip ?> >
				<img src="<?= $tmpFolder->iconPath() ?>" <?= $redir ?>>
			</div>
			<div class="objLabel" <?= $tooltip.$redir ?>>
				<?= Txt::reduce($tmpFolder->name,60) ?>
			</div>
			<div class="objDetails">
				<div><?= $tmpFolder->contentDescription() ?></div>
				<div><?= $tmpFolder->folderDetails() ?></div>
			</div>
			<div class="objAutorDate"><?= $tmpFolder->autorDate(true) ?></div>
		</div>
	</div>
<?php } ?>