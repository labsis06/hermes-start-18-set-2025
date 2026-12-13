<?php
defined('_JEXEC') or die;

$escape = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$assets = 'modules/mod_hermeseventi/assets/';
$wa = \Joomla\CMS\Factory::getApplication()->getDocument()->getWebAssetManager();
$wa->registerAndUseStyle('hermes.catalogo', $assets . 'catalogo.css', ['version' => 'auto']);
$wa->registerAndUseScript('hermes.catalogo', $assets . 'catalogo.js', ['version' => 'auto'], ['defer' => true]);

$tipi = array_unique(array_map(static fn ($evento) => trim((string) ($evento->tipo ?? '')), $eventi));
$aree = array_unique(array_map(static fn ($evento) => trim((string) ($evento->area ?? '')), $eventi));
natcasesort($tipi);
natcasesort($aree);
?>

<section class="hermes-catalog" lang="it">
    <h1>Archivio delle forme d’onda</h1>
    <form class="hermes-filters" aria-label="Filtri del catalogo">
        <label>Tipo di evento
            <select name="tipo">
                <option value="">Tutti i tipi</option>
                <?php foreach (array_filter($tipi, 'strlen') as $tipo) : ?>
                    <option value="<?= $escape($tipo) ?>"><?= $escape($tipo) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Area
            <select name="area">
                <option value="">Tutte le aree</option>
                <?php foreach (array_filter($aree, 'strlen') as $area) : ?>
                    <option value="<?= $escape($area) ?>"><?= $escape($area) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Data <input type="date" name="data"></label>
        <label>Ora <input type="time" name="ora"></label>
        <label>Ordina per
            <select name="ordine">
                <option value="default">Ordine originale</option>
                <option value="data_asc">Data crescente</option>
                <option value="data_desc">Data decrescente</option>
                <option value="tipo_asc">Tipo A–Z</option>
                <option value="tipo_desc">Tipo Z–A</option>
            </select>
        </label>
        <button type="reset" class="hermes-button hermes-secondary">Azzera filtri</button>
    </form>

    <p class="hermes-results" role="status"><?= count($eventi) ?> <?= count($eventi) === 1 ? 'evento' : 'eventi' ?></p>
    <div class="hermes-eventi">
    <?php foreach ($eventi as $evento) :
        $tipo = trim((string) ($evento->tipo ?? ''));
        $area = trim((string) ($evento->area ?? ''));
        $data = trim((string) ($evento->data ?? ''));
        $ora = trim((string) ($evento->ora ?? ''));
        $stazione = trim((string) ($evento->stazione_first ?? ''));
        $md = $evento->Md ?? '';
        $note = trim((string) ($evento->note ?? ''));
        $immagini = array_values(array_filter(array_map('trim', explode('||', $evento->percorso_file ?? '')), 'strlen'));
        $altre = max(0, count($immagini) - 1);
        $titolo = ($tipo ?: 'Evento') . ' · ' . ($area ?: 'Area non indicata');
        $metadati = implode(' · ', array_filter([$data, $ora, $stazione !== '' ? 'Stazione ' . $stazione : '']));
        ?>
        <article class="evento" data-tipo="<?= $escape($tipo) ?>" data-area="<?= $escape($area) ?>"
            data-data="<?= $escape($data) ?>" data-ora="<?= $escape($ora) ?>">
            <header class="hermes-event-header">
                <span class="hermes-type"><?= $escape($tipo ?: 'Tipo non indicato') ?></span>
                <h2><?= $escape($area ?: 'Area non indicata') ?></h2>
            </header>
            <div class="hermes-waveforms">
                <?php if (!$immagini) : ?>
                    <p class="hermes-waveform-empty">Nessuna immagine associata</p>
                <?php endif; ?>
                <?php foreach ($immagini as $index => $img) :
                    $src = JUri::base() . ltrim($img, '/');
                    $label = 'Immagine ' . ($index + 1);
                    ?>
                    <?php if ($index === 1) : ?>
                        <details class="hermes-more">
                            <summary><?= $altre === 1 ? '1 altra immagine' : $altre . ' altre immagini' ?></summary>
                            <div class="hermes-extra-waveforms">
                    <?php endif; ?>
                    <figure class="hermes-waveform">
                        <a class="hermes-waveform-link" href="<?= $escape($src) ?>" target="_blank" rel="noopener"
                            aria-label="<?= $escape('Ingrandisci ' . strtolower($label) . ' · ' . $titolo) ?>">
                            <img src="<?= $escape($src) ?>" alt="<?= $escape($label . ' · ' . $titolo) ?>"
                                <?= $index > 0 ? 'loading="lazy"' : '' ?> decoding="async">
                            <span class="hermes-waveform-empty" hidden>Immagine non disponibile</span>
                        </a>
                        <figcaption>
                            <span><?= $escape($label) ?></span>
                            <label class="hermes-select">
                                <input type="checkbox" class="compare-check" data-src="<?= $escape($src) ?>"
                                    data-title="<?= $escape($titolo . ' · ' . $label) ?>"
                                    data-meta="<?= $escape($metadati) ?>">
                                Confronta<span class="visually-hidden"> <?= $escape(strtolower($label) . ' · ' . $titolo) ?></span>
                            </label>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
                <?php if ($altre) : ?>
                            </div>
                        </details>
                <?php endif; ?>
            </div>
            <footer class="hermes-event-footer">
                <p><?= $escape($metadati !== '' ? $metadati : 'Data e stazione non indicate') ?><?= $md !== '' ? ' · Md ' . $escape($md) : '' ?></p>
                <details class="hermes-event-details">
                    <summary>Dettagli evento</summary>
                    <div class="dettagli">
                    <p><strong>ID Evento:</strong> <?php echo nl2br(htmlspecialchars($evento->id)); ?></p>
                    <?php if (!empty($managerMenuId)): ?>
                        <p><a class="btn btn-primary hermes-edit-event" href="<?php echo htmlspecialchars(
                            \Joomla\CMS\Router\Route::_('index.php?Itemid=' . (int) $managerMenuId . '&hermes_edit_event=' . (int) $evento->id, false),
                            ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
                        ); ?>">Modifica evento</a></p>
                    <?php endif; ?>
                    <p><strong>Stazione:</strong> <?= $escape($stazione !== '' ? $stazione : 'ND') ?>
                    </p>

                    <p><strong>ML:</strong> <?php $ML = $evento->ML ?? '';
                     echo nl2br(htmlspecialchars($ML !== '' ? $ML : 'ND')); ?>
                    </p>

                    <p><strong>Mw:</strong> <?php $Mw = $evento->Mw ?? '';
                     echo nl2br(htmlspecialchars($Mw !== '' ? $Mw : 'ND')); ?>
                    </p>

                    <p><strong>Profondità:</strong> <?php $prof = $evento->prof ?? '';
                     echo nl2br(htmlspecialchars($prof !== '' ? $prof : 'ND')); ?>
                    </p>

                    <p><strong>Latitudine:</strong> <?php $lat = $evento->lat ?? '';
                     echo nl2br(htmlspecialchars($lat !== '' ? $lat : 'ND')); ?>
                    </p>

                    <p><strong>Longitudine:</strong> <?php $lon = $evento->lon ?? '';
                     echo nl2br(htmlspecialchars($lon !== '' ? $lon : 'ND')); ?>
                    </p>

                    <p><strong>Wessel link:</strong>
                    <?php
                    $wessel_link = trim($evento->wessel_link ?? '');
                    if ($wessel_link === '') {
                        echo 'ND';
                    } else {
                        // aggiunge http:// se manca lo schema
                        $url = $wessel_link;
                        if (!preg_match('#^https?://#i', $url)) {
                            $url = 'http://' . $url;
                        }
                        $safe_url = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
                        $label = htmlspecialchars($wessel_link, ENT_QUOTES, 'UTF-8');
                        echo '<a href="' . $safe_url . '" target="_blank" rel="noopener noreferrer">' . nl2br($label) . '</a>';
                    }
                    ?>
                    </p>

                    <p class="evento-link-aggiuntivi"><strong>Link aggiuntivi:</strong>
                    <?php $linkAggiuntivi = ModHermesEventiHelper::getLinkAggiuntivi($evento->link_aggiuntivi ?? null); ?>
                    <?php if (!$linkAggiuntivi): ?>
                        ND
                    <?php else: ?>
                        <?php foreach ($linkAggiuntivi as $link): ?>
                            <br><a href="<?php echo htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </p>

                    <?php if ($note !== '') : ?>
                        <aside class="hermes-note">
                            <h3>Note sull’evento</h3>
                            <p><?= nl2br($escape($note)) ?></p>
                        </aside>
                    <?php endif; ?>


                        <?php
                        // Mostra immagini associate tramite tabella hermes_immagini
                        $db = JFactory::getDbo();
                        $query = $db->getQuery(true)
                            ->select($db->quoteName(array('nome_file', 'percorso_file')))
                            ->from($db->quoteName('hermes_immagini'))
                            ->where($db->quoteName('id_evento') . ' = ' . (int)$evento->id);
                        $db->setQuery($query);
                        $hermes_immag = $db->loadObjectList();
                        if ($hermes_immag && count($hermes_immag) > 0) {
                            echo '<div class="hermes-immagini" style="margin:15px 0; padding:10px; background:#f5f5f5; border-radius:8px;">';
                            echo '<strong>Immagini disponibili per questo evento:</strong><ul style="list-style-type: disc; padding-left: 20px;">';
                            foreach ($hermes_immag as $immag) {
                                $immag_url = JUri::base() . ltrim($immag->percorso_file, '/');
                                echo '<li><a href="' . htmlspecialchars($immag_url, ENT_QUOTES, 'UTF-8') . '" download="' . htmlspecialchars($immag->nome_file, ENT_QUOTES, 'UTF-8') . '" style="color:#333; text-decoration:underline;">' . htmlspecialchars($immag->nome_file) . '</a></li>';
                            }
                            echo '</ul></div>';
                        }
                        ?>


                        <?php
                        // Mostra file generici associati tramite tabella hermes_files
                        $db = JFactory::getDbo();
                        $query = $db->getQuery(true)
                            ->select($db->quoteName(array('nome_file', 'percorso_file')))
                            ->from($db->quoteName('hermes_files'))
                            ->where($db->quoteName('id_evento') . ' = ' . (int)$evento->id);
                        $db->setQuery($query);
                        $hermes_files = $db->loadObjectList();
                        if ($hermes_files && count($hermes_files) > 0) {
                            echo '<div class="hermes-files-generici" style="margin:15px 0; padding:10px; background:#f5f5f5; border-radius:8px;">';
                            echo '<strong>File disponibili per questo evento:</strong><ul style="list-style-type: disc; padding-left: 20px;">';
                            foreach ($hermes_files as $file) {
                                $file_url = JUri::base() . ltrim($file->percorso_file, '/');
                                echo '<li><a href="' . htmlspecialchars($file_url, ENT_QUOTES, 'UTF-8') . '" download="' . htmlspecialchars($file->nome_file, ENT_QUOTES, 'UTF-8') . '" style="color:#333; text-decoration:underline;">' . htmlspecialchars($file->nome_file) . '</a></li>';
                            }
                            echo '</ul></div>';
                        }
                        ?>

             <?php
                        // Mostra pubblicazioni associate tramite tabella hermes_pubblicazioni
                        $db = JFactory::getDbo();
                        $query = $db->getQuery(true)
                            ->select($db->quoteName(array('nome_file', 'percorso_file')))
                            ->from($db->quoteName('hermes_pubblicazioni'))
                            ->where($db->quoteName('id_evento') . ' = ' . (int)$evento->id);
                        $db->setQuery($query);
                        $hermes_pubblicazioni = $db->loadObjectList();
                        if ($hermes_pubblicazioni && count($hermes_pubblicazioni) > 0) {
                            echo '<div class="hermes-pubblicazioni" style="margin:15px 0; padding:10px; background:#f5f5f5; border-radius:8px;">';
                            echo '<strong>Pubblicazioni disponibili per questo evento:</strong><ul style="list-style-type: disc; padding-left: 20px;">';
                            foreach ($hermes_pubblicazioni as $pub) {
                                $pub_url = JUri::base() . ltrim($pub->percorso_file, '/');
                                echo '<li><a href="' . htmlspecialchars($pub_url, ENT_QUOTES, 'UTF-8') . '" download="' . htmlspecialchars($pub->nome_file, ENT_QUOTES, 'UTF-8') . '" style="color:#333; text-decoration:underline;">' . htmlspecialchars($pub->nome_file) . '</a></li>';
                            }
                            echo '</ul></div>';
                        }
                        ?>
                    </div>
                </details>
            </footer>
        </article>
    <?php endforeach; ?>
    </div>

    <p class="hermes-no-results" <?= $eventi ? 'hidden' : '' ?>>Nessun evento corrisponde ai filtri.</p>

    <div class="hermes-selection" hidden>
        <p class="hermes-selection-count" role="status"></p>
        <p class="hermes-selection-limit" role="status"></p>
        <div class="hermes-actions">
            <button type="button" class="hermes-button hermes-secondary" data-clear>Svuota</button>
            <button type="button" class="hermes-button hermes-primary" data-compare>Apri confronto</button>
        </div>
    </div>

    <dialog class="hermes-dialog hermes-comparison" aria-label="Confronto forme d’onda">
        <header class="hermes-dialog-header">
            <h2>Confronto forme d’onda</h2>
            <div class="hermes-actions">
                <button type="button" class="hermes-button hermes-secondary" data-print>Stampa</button>
                <form method="dialog"><button class="hermes-button hermes-secondary">Chiudi</button></form>
            </div>
        </header>
        <div class="hermes-comparison-traces"></div>
    </dialog>

    <dialog class="hermes-dialog hermes-gallery" aria-label="Immagine ingrandita">
        <header class="hermes-dialog-header">
            <h2 class="hermes-gallery-title"></h2>
            <form method="dialog"><button class="hermes-button hermes-secondary">Chiudi</button></form>
        </header>
        <div class="hermes-gallery-image"></div>
        <div class="hermes-actions">
            <button type="button" class="hermes-button hermes-secondary" data-previous>Precedente</button>
            <button type="button" class="hermes-button hermes-secondary" data-next>Successiva</button>
            <a class="hermes-button hermes-secondary" data-download download>Scarica immagine</a>
        </div>
    </dialog>
</section>
