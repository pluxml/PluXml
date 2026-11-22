<?php

/**
 * Gestion des médias
 *
 * @package PLX
 * @author  Stephane F, Pedro "P3ter" CADETE
 **/

require 'prepend.php';

if(!isset($plxAdmin)) {
	redirectLogin();
}

# Sécurisation du chemin du dossier
if(isset($_POST['folder']) AND $_POST['folder']!='.' AND !plxUtils::checkSource($_POST['folder'])) {
	$_POST['folder']='.';
}

# Hook Plugins
eval($plxAdmin->plxPlugins->callHook('AdminMediasPrepend'));

# Recherche du type de medias à afficher via la session
if(empty($_SESSION['medias'])) {
	$_SESSION['medias'] = $plxAdmin->aConf['medias'];
	$_SESSION['folder'] = '';
}
elseif(!empty($_POST['folder'])) {
	$_SESSION['currentfolder']= (isset($_SESSION['folder'])?$_SESSION['folder']:'');
	$_SESSION['folder'] = ($_POST['folder']=='.'?'':$_POST['folder']);
}

# Nouvel objet de type plxMedias
$plxMediasRoot = PLX_ROOT.$_SESSION['medias'];
if($plxAdmin->aConf['userfolders'] AND $_SESSION['profil'] == PROFIL_WRITER) {
	$plxMediasRoot .= $_SESSION['user'].'/';
}
$plxMedias = new plxMedias($plxMediasRoot, $_SESSION['folder']);

if(!empty($_POST)) {
	if(isset($_POST['btn_newfolder']) AND !empty($_POST['newfolder'])) {
		if($plxMedias->newDir($_POST['newfolder'])) {
			$_SESSION['folder'] = $_SESSION['folder'].$_POST['newfolder'].'/';
		}
	} elseif(isset($_POST['btn_renamefile']) AND !empty($_POST['newname'])) {
		$plxMedias->renameFile($_POST['oldname'], $_POST['newname']);
	} elseif(!empty($_POST['folder']) AND $_POST['folder'][0] != '.' AND isset($_POST['btn_delete'])) {
		if($plxMedias->deleteDir($_POST['folder'])) {
			$_SESSION['folder'] = '';
		}
	} elseif(isset($_POST['btn_upload'])) {
		$plxMedias->uploadFiles($_FILES, $_POST);
	} elseif(isset($_PPOST['selectionBtn'])) {
		if(!empty($_POST['selection']) and !empty($_POST['idFile']) and is_array($_POST['idFile'])) {
			switch($_POST['selection']) {
				case 'delete': $plxMedias->deleteFiles($_POST['idFile']); break;
				case 'move': $plxMedias->moveFiles($_POST['idFile'], $_SESSION['currentfolder'], $_POST['folder']); break;
				case 'thumbs': $plxMedias->makeThumbs($_POST['idFile'], $plxAdmin->aConf['miniatures_l'], $plxAdmin->aConf['miniatures_h']); break;
				default:
			}
		}
	}
	$_SESSION['sort_medias'] = $_POST['sort_medias'];
	reloadPage();
}
if(empty($_SESSION['sort_medias'])) {
	$_SESSION['sort_medias'] = 'name';
}

# Tri de l'affichage des fichiers
if(!empty($_SESSION['sort_medias'])) {
	$reverse = ($_SESSION['sort_medias'][0] == '-') ? -1 : 1;
	switch(ltrim($_SESSION['sort_medias'], '-')) {
		case 'name':		usort($plxMedias->aFiles, function($a, $b) use($reverse) { return $reverse * strcmp($a['name'], $b['name']); }); break;
		case 'path':		usort($plxMedias->aFiles, function($a, $b) use($reverse) { return $reverse * strcmp(mime_content_type($a['path']), mime_content_type($b['path'])); }); break;
		case 'filesize':	usort($plxMedias->aFiles, function($a, $b) use($reverse) { return $reverse * ($a['filesize'] - $b['filesize']); }); break;
		case 'date':		usort($plxMedias->aFiles, function($a, $b) use($reverse) { return $reverse * ($a['date'] - $b['date']); }); break;
	}
}

# Contenu des 2 listes déroulantes
const SELECTION_LIST = array(
	''			=> L_FOR_SELECTION,
	'move'		=> L_PLXMEDIAS_MOVE_FOLDER,
	'thumbs'	=> L_MEDIAS_RECREATE_THUMB,
	'-'			=>'-----',
	'delete'	=>L_DELETE_FILE,
);

$curFolder = plxUtils::strCheck(basename($_SESSION['medias']) . '/' . $_SESSION['folder']);

function breadcrumb(string $curFolder, bool $link=false):string {
	$output = L_MEDIAS_DIRECTORY . ' : ';
	if ($link) {
		$output .= '<a href="javascript:void(0)" onclick="document.forms[1].folder.value=\'.\'; document.forms[1].submit(); return true;">(' . L_PLXMEDIAS_ROOT .')</a>';
	} else {
		$output .= L_PLXMEDIAS_ROOT;
	}
	$output .= ' / ';

	$path='';
	foreach(explode('/', $curFolder) as $id => $folder) {
		if($id == 0) {
			continue;
		}
		if(!empty($folder)) {
			if($link) {
				$path .= $folder.'/';
				$output .= '<a href="javascript:void(0)" onclick="document.forms[1].folder.value=\'' . $path . '\'; document.forms[1].submit();return true;">' . $folder . '</a>';
			} else {
				$output .= $folder;
			}
			$output .= ' / ';
		}
	}
	return $output;
}

# On inclut le header
require 'top.php';

# Hook Plugins
eval($plxAdmin->plxPlugins->callHook('AdminMediasTop'));

$token = plxToken::getTokenPostMethod();
?>
<dialog id="dlgRenameFile" closedby="any"> <!-- Rename File Dialog -->
	<form method="post">
		<?= $token ?>
		<input id="id_oldname" type="hidden" name="oldname" />
		<input id="id_newname" type="text" name="newname" value="" maxlength="50" size="15" placeholder="<?= L_MEDIAS_NEW_NAME ?>" required />
		<button name="btn_renamefile" title="<?= L_MEDIAS_RENAME ?>">✅</button>
		<button type="button" command="close" commandfor="dlgRenameFile" title="<?= L_CANCEL ?>">❌</button>
	</form>
</dialog>
<dialog id="dlgNewFolder" closedby="any"> <!-- New Folder Dialog -->
	<form method="post">
		<?= $token ?>
		<input id="id_newfolder" type="text" name="newfolder" value="" maxlength="50" size="15" placeholder="<?= L_MEDIAS_NEW_FOLDER ?>" />
		<button name="btn_newfolder" title="<?= L_MEDIAS_CREATE_FOLDER ?>">✅</button>
		<button  type="button" commandfor="dlgNewFolder" command="close"title="<?= L_CANCEL ?>">❌</button>
	</form>
</dialog>
<input type="checkbox" id="id_toggle">
<form method="post" id="form_medias"> <!-- Files manager -->
	<?= $token ?>
	<div class="inline-form" id="files_manager">
		<div class="inline-form action-bar">
			<h2><?= L_MEDIAS_TITLE ?></h2>
			<p><?= breadcrumb($curFolder, true) ?></p>
			<?php plxUtils::printSelect('selection', SELECTION_LIST, '', false, 'no-margin') ?>
			<input type="submit" name="selectionBtn" value="<?= L_OK ?>" data-selection="idFile[]" />
			<span class="sml-hide med-show">&nbsp;&nbsp;&nbsp;</span>
			<button type="button" class="toggle_divs"><?= L_MEDIAS_ADD_FILE ?></button>
			<button type="button" commandfor="dlgNewFolder" command="show-modal"><?= L_MEDIAS_NEW_FOLDER ?></button>
<?php if(!empty($_SESSION['folder'])) { ?>
			<span class="sml-hide med-show">&nbsp;&nbsp;&nbsp;</span><input type="submit" name="btn_delete" class="red" value="<?= L_DELETE_FOLDER ?>" onclick="return confirm('<?php printf(L_MEDIAS_DELETE_FOLDER_CONFIRM, $curFolder) ?>')" />
<?php } ?>
			<input type="hidden" name="sort_medias" value="<?= $_SESSION['sort_medias'] ?>" />
		</div>

		<div style="display: flex; justify-content: space-between;">
			<div>
				<?= L_MEDIAS_FOLDER ?>&nbsp;:&nbsp;<?php $plxMedias->contentFolder() ?>
			</div>
			<div>
				<input type="text" id="medias-search" onkeyup="plugFilter()" placeholder="<?= L_SEARCH ?>..." title="<?= L_SEARCH ?>" />
			</div>
		</div>

		<div class="scrollable-table">
			<table id="medias-table" class="full-width">
				<thead>
					<tr>
						<th class="checkbox"><input type="checkbox" onclick="checkAll(this.form, 'idFile[]')" /></th>
						<th>&nbsp;</th>
						<th data-key="name"><?= L_MEDIAS_FILENAME ?></th>
						<th data-key="path">Mimetype</th>
						<th><?= L_MEDIAS_EXTENSION ?></th>
						<th data-key="filesize"><?= L_MEDIAS_FILESIZE ?></th>
						<th><?= L_MEDIAS_DIMENSIONS ?></th>
						<th data-key="date"><?= L_MEDIAS_DATE ?></th>
					</tr>
				</thead>
				<tbody id="medias-table-tbody">
<?php
				# Si on a des fichiers
				if($plxMedias->aFiles) {
					foreach($plxMedias->aFiles as $v) { # Pour chaque fichier
						$isImage = (preg_match(plxMedias::IMG_EXTS, $v['extension']) === 1);
						$isSVG = (strtolower($v['extension']) == '.svg');
						$classList = '';
						$dataset = '';
						if($isImage) {
							$classList = 'thumb';
							if(plxUtils::thumbName($v['name']) != $v['.thumb']) {
								$dataset = 'data-img="' . $v['path'] . '"';
							}
						} elseif($isSVG) {
							$classList = 'thumb svg';
						}
						$title = pathinfo($v['name'], PATHINFO_FILENAME);
						$icon = '<img alt="' . $title . '" src="' . $v['.thumb'] . '" class="' . $classList . '" ' . $dataset .'/>';
?>
					<tr>
					<td><input type="checkbox" name="idFile[]" value="<?= $v['name'] ?>" /></td>
					<td class="icon">
<?php
						if(($isImage or $isSVG) and is_file($v['path'])) {
							echo $icon;
						} else {
?>
<a class="overlay" title="<?= $title ?>" href="<?= $v['path'] ?>" target="_blank"><?= $icon ?></a>
<?php
						}
?>
					</td>
					<td data-sort="<?= $title . $v['extension'] ?>">
						<a class="imglink" target="_blank" title="<?= $title ?>" href="<?= $v['path'] ?>"><?= $title . $v['extension'] ?></a>
						<div data-copy="<?= str_replace(PLX_ROOT, '', $v['path']) ?>" title="<?= L_MEDIAS_LINK_COPYCLP ?>" class="ico">&#128203;
							<div><?= L_MEDIAS_LINK_COPYCLP_DONE ?></div>
						</div>
						<div data-rename="<?= $v['path'] ?>" title="<?= L_RENAME_FILE ?>" class="ico">&#9998;</div>
						<br />
<?php
							$href = plxUtils::thumbName($v['path']);
							if($isImage AND is_file($href)) {
?>
						<?= L_MEDIAS_THUMB ?> : <a target="_blank" title="<?= $title ?>" href="<?= $href ?>"><?= plxUtils::strCheck(basename($href)) ?></a>
						<div data-copy="<?= str_replace(PLX_ROOT, '', $href) ?>" title="<?= L_MEDIAS_LINK_COPYCLP ?>" class="ico">&#128203;
							<div><?= L_MEDIAS_LINK_COPYCLP_DONE ?></div>
						</div>
<?php
							}
?>
						</td>
						<td><?= mime_content_type($v['path']) ?></td>
						<td><?= strtoupper($v['extension']) ?></td>
						<td data-sort="<?= $v['filesize'] ?>">
<?php
							echo plxUtils::formatFilesize($v['filesize']);
							if($isImage AND is_file($href)) {
								echo '<br />'.plxUtils::formatFilesize($v['thumb']['filesize']);
							}
?>
						</td>
<?php
						$dimensions = '&nbsp;';
						if($isImage AND (isset($v['infos']) AND isset($v['infos'][0]) AND isset($v['infos'][1]))) {
							$dimensions = $v['infos'][0].' x '.$v['infos'][1];
						}
						if($isImage AND is_file($href)) {
							$dimensions .= '<br />'.$v['thumb']['infos'][0].' x '.$v['thumb']['infos'][1];
						}
?>
						<td><?= $dimensions ?></td>
						<td data-sort="<?= $v['date'] ?>"><?= plxDate::formatDate(plxDate::timestamp2Date($v['date'])) ?></td>
					</tr>
<?php
					}
				}
				else {
?>
					<tr>
						<td colspan="8" class="center"><?= L_MEDIAS_NO_FILE ?></td>
					</tr>
<?php
				}
?>
				</tbody>
			</table>
		</div>
	</div>
</form>

<form method="post" id="form_uploader" class="form_uploader" enctype="multipart/form-data"> <!-- uploader -->
	<div id="files_uploader">
		<?= $token ?>
		<div class="inline-form action-bar">
			<h2 class="h4"><?= L_MEDIAS_TITLE ?></h2>
			<p><?= breadcrumb($curFolder) ?></p>
			<input type="submit" name="btn_upload" id="btn_upload" value="<?= L_MEDIAS_SUBMIT_FILE ?>" />
		</div>
		<p><a class="back toggle_divs" href="javascript:void(0)"><?= L_MEDIAS_BACK ?></a></p>
		<p><?= L_MEDIAS_MAX_UPLOAD_NBFILE ?> : <?= ini_get('max_file_uploads') ?></p>
		<p>
			<?= L_MEDIAS_MAX_UPLOAD_FILE ?> : <?= $plxMedias->maxUpload['display'] ?>
			<?php if($plxMedias->maxPost['value'] > 0) echo ' / ' . L_MEDIAS_MAX_POST_SIZE . ' : ' . $plxMedias->maxPost['display']; ?>
		</p>
		<div>
			<input id="selector_0" type="file" multiple="multiple" name="selector_0[]" accept="image/*,audio/*,video/*,.pdf,.zip" />
			<div class="files_list" id="files_list" style="margin: 1rem 0 1rem 0;"></div>
		</div>
		<div class="grid">
			<div class="col sma-12 med-4">
				<ul class="unstyled-list">
					<li><?= L_MEDIAS_RESIZE ?>&nbsp;:&nbsp;</li>
					<li><input type="radio" checked="checked" name="resize" value="" />&nbsp;<?= L_MEDIAS_RESIZE_NO ?></li>
<?php
						foreach(IMG_REDIM as $redim) {
?>
					<li><input type="radio" name="resize" value="<?= $redim ?>" />&nbsp;<?= $redim ?></li>
<?php
						}
?>
					<li>
						<input type="radio" name="resize" value="<?= intval($plxAdmin->aConf['images_l' ]).'x'.intval($plxAdmin->aConf['images_h' ]) ?>" />&nbsp;<?= intval($plxAdmin->aConf['images_l' ]).'x'.intval($plxAdmin->aConf['images_h' ]) ?>
						&nbsp;&nbsp;(<a href="parametres_affichage.php"><?= L_MEDIAS_MODIFY ?>)</a>
					</li>
					<li>
						<input type="radio" name="resize" value="user" />&nbsp;
						<input type="text" size="2" maxlength="4" name="user_w" />&nbsp;x&nbsp;
						<input type="text" size="2" maxlength="4" name="user_h" />
					</li>
				</ul>
			</div>
			<div class="col sma-12 med-8">
				<ul class="unstyled-list">
					<li><?= L_MEDIAS_THUMBS ?>&nbsp;:&nbsp;</li>
					<li>
						<input <?php if(!$plxAdmin->aConf['thumbs']) { echo 'checked'; } ?> type="radio" name="thumb" value="" />&nbsp;<?= L_MEDIAS_THUMBS_NONE ?>
					</li>
					<?php
						foreach(IMG_THUMB as $thumb) {
?>
					<li><input type="radio" name="thumb" value="<?= $thumb ?>" />&nbsp;<?= $thumb ?></li>
<?php
						}
?>
					<li>
						<?php $sel = ($plxAdmin->aConf['thumbs'] ? ' checked="checked"' : '') ?>
						<input<?= $sel ?> type="radio" name="thumb" value="<?= intval($plxAdmin->aConf['miniatures_l' ]).'x'.intval($plxAdmin->aConf['miniatures_h' ]) ?>" />&nbsp;<?= intval($plxAdmin->aConf['miniatures_l' ]).'x'.intval($plxAdmin->aConf['miniatures_h' ]) ?>
						&nbsp;&nbsp;(<a href="parametres_affichage.php"><?= L_MEDIAS_MODIFY ?>)</a>
					</li>
					<li>
						<input type="radio" name="thumb" value="user" />&nbsp;
						<input type="text" size="2" maxlength="4" name="thumb_w" />&nbsp;x&nbsp;
						<input type="text" size="2" maxlength="4" name="thumb_h" />
					</li>
				</ul>
			</div>
		</div>
<?php eval($plxAdmin->plxPlugins->callHook('AdminMediasUpload')) # Hook Plugins ?>
	</div>
</form>
<dialog id="dlgZoombox" closeby="any"><!-- visioneuse d'images '-->
	<img id="zoombox-img" /><button type="button" commandfor="dlgZoombox" command="close" >❌</button>
</dialog>
<input id="clipboard" type="text" value="" style="display: none;" />
<script type="text/javascript" src="js/medias.js"></script>
<?php

# Hook Plugins
eval($plxAdmin->plxPlugins->callHook('AdminMediasFoot'));

# On inclut le footer
require 'foot.php';
