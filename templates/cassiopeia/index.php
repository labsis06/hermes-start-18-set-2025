<?php

/**
 * @package     Joomla.Site
 * @subpackage  Templates.cassiopeia
 *
 * @copyright   (C) 2017 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Router\Route;

/** @var Joomla\CMS\Document\HtmlDocument $this */

$app   = Factory::getApplication();
$input = $app->getInput();
$wa    = $this->getWebAssetManager();

// Browsers support SVG favicons
$this->addHeadLink(HTMLHelper::_('image', 'joomla-favicon.svg', '', [], true, 1), 'icon', 'rel', ['type' => 'image/svg+xml']);
$this->addHeadLink(HTMLHelper::_('image', 'favicon.ico', '', [], true, 1), 'alternate icon', 'rel', ['type' => 'image/vnd.microsoft.icon']);
$this->addHeadLink(HTMLHelper::_('image', 'joomla-favicon-pinned.svg', '', [], true, 1), 'mask-icon', 'rel', ['color' => '#000']);

// Detecting Active Variables
$option   = $input->getCmd('option', '');
$view     = $input->getCmd('view', '');
$layout   = $input->getCmd('layout', '');
$task     = $input->getCmd('task', '');
$itemid   = $input->getCmd('Itemid', '');
$sitename = htmlspecialchars($app->get('sitename'), ENT_QUOTES, 'UTF-8');
$menu = $app->getMenu()->getActive();
$defaultMenuItem = $app->getMenu()->getDefault();
$showEventCards = $input->getBool('hermes_events', false);
$hermesUtilityPage = $input->getBool('hermes_utilita', false);
$hermesUtilityManage = $input->getBool('hermes_utilita_gestione', false);
$hermesHome = !$showEventCards && !$hermesUtilityPage && !$hermesUtilityManage && $menu && (
    ($defaultMenuItem && (int) $menu->id === (int) $defaultMenuItem->id)
    || (!$defaultMenuItem && !empty($menu->home))
);

// Prefer the exact Joomla menu title/alias, so "Eventi" cannot resolve to a
// secondary page such as event management or event editing.
$findHomeLink = static function (array $keywords) use ($app) {
    $items = $app->getMenu()->getMenu();
    $candidates = [];

    foreach ($items as $menuItem) {
        $title = trim((string) ($menuItem->title ?? ''));
        $alias = trim((string) ($menuItem->alias ?? ''));
        $score = null;

        foreach ($keywords as $keyword) {
            if (strcasecmp($title, $keyword) === 0 || strcasecmp($alias, $keyword) === 0) {
                $score = 0;
                break;
            }

            if (stripos($title, $keyword) === 0 || stripos($alias, $keyword) === 0) {
                $score = min($score ?? 99, 1);
            } elseif (stripos($title, $keyword) !== false || stripos($alias, $keyword) !== false) {
                $score = min($score ?? 99, 2);
            }
        }

        if ($score !== null && !empty($menuItem->link)) {
            $candidates[] = ['score' => $score, 'item' => $menuItem];
        }
    }

    usort($candidates, static fn($a, $b) => $a['score'] <=> $b['score']);

    foreach ($candidates as $candidate) {
        $menuItem = $candidate['item'];
        $link = $menuItem->link;

        if (strpos($link, 'Itemid=') === false) {
            $link .= (strpos($link, '?') === false ? '?' : '&') . 'Itemid=' . (int) $menuItem->id;
        }

        return Route::_($link);
    }

    return Route::_('index.php');
};

// The events card opens the original home component, which contains the event cards.
$eventsUrl = Route::_('index.php' . ($defaultMenuItem
    ? '?Itemid=' . (int) $defaultMenuItem->id . '&hermes_events=1'
    : '?hermes_events=1'));
$archiveUrl = $findHomeLink(['archivio']);
$toolsUrl = Route::_('index.php?hermes_utilita=1');

$hermesUtilityRoot = null;
$hermesUtilityCategories = [];
$hermesUtilityArticles = [];
$user = $app->getIdentity();
$canManageUtilities = $user->authorise('core.create', 'com_content')
    || $user->authorise('core.edit', 'com_content')
    || $user->authorise('core.manage', 'com_content');

if ($hermesUtilityPage && !$hermesUtilityManage) {
    $db = Factory::getDbo();
    $query = $db->getQuery(true)
        ->select($db->quoteName(['id', 'title', 'description']))
        ->from($db->quoteName('#__categories'))
        ->where($db->quoteName('extension') . ' = ' . $db->quote('com_content'))
        ->where($db->quoteName('published') . ' = 1')
        ->where('(' . $db->quoteName('alias') . ' = ' . $db->quote('utilita')
            . ' OR ' . $db->quoteName('title') . ' = ' . $db->quote('Utilità') . ')')
        ->order($db->quoteName('id') . ' ASC');
    $db->setQuery($query, 0, 1);
    $hermesUtilityRoot = $db->loadObject();

    if ($hermesUtilityRoot) {
        $viewLevels = array_map('intval', $user->getAuthorisedViewLevels());
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'title', 'alias', 'description']))
            ->from($db->quoteName('#__categories'))
            ->where($db->quoteName('extension') . ' = ' . $db->quote('com_content'))
            ->where($db->quoteName('parent_id') . ' = ' . (int) $hermesUtilityRoot->id)
            ->where($db->quoteName('published') . ' = 1')
            ->where($db->quoteName('access') . ' IN (' . implode(',', $viewLevels ?: [1]) . ')')
            ->order($db->quoteName('lft') . ' ASC');
        $db->setQuery($query);
        $hermesUtilityCategories = $db->loadObjectList();

        foreach ($hermesUtilityCategories as $category) {
            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'title', 'alias', 'introtext']))
                ->from($db->quoteName('#__content'))
                ->where($db->quoteName('catid') . ' = ' . (int) $category->id)
                ->where($db->quoteName('state') . ' = 1')
                ->where($db->quoteName('access') . ' IN (' . implode(',', $viewLevels ?: [1]) . ')')
                ->order($db->quoteName('created') . ' DESC');
            $db->setQuery($query);
            $hermesUtilityArticles[$category->id] = $db->loadObjectList();
        }
    }
}
$pageclass = $menu !== null ? $menu->getParams()->get('pageclass_sfx', '') : '';

// Color Theme
$paramsColorName = $this->params->get('colorName', 'colors_standard');
$assetColorName  = 'theme.' . $paramsColorName;

// Use a font scheme if set in the template style options
$paramsFontScheme = $this->params->get('useFontScheme', false);
$fontStyles       = '';

if ($paramsFontScheme) {
    if (stripos($paramsFontScheme, 'https://') === 0) {
        $this->getPreloadManager()->preconnect('https://fonts.googleapis.com/', ['crossorigin' => 'anonymous']);
        $this->getPreloadManager()->preconnect('https://fonts.gstatic.com/', ['crossorigin' => 'anonymous']);
        $this->getPreloadManager()->preload($paramsFontScheme, ['as' => 'style', 'crossorigin' => 'anonymous']);
        $wa->registerAndUseStyle('fontscheme.current', $paramsFontScheme, [], ['rel' => 'lazy-stylesheet', 'crossorigin' => 'anonymous']);

        if (preg_match_all('/family=([^?:]*):/i', $paramsFontScheme, $matches) > 0) {
            $fontStyles = '--cassiopeia-font-family-body: "' . str_replace('+', ' ', $matches[1][0]) . '", sans-serif;
			--cassiopeia-font-family-headings: "' . str_replace('+', ' ', $matches[1][1] ?? $matches[1][0]) . '", sans-serif;
			--cassiopeia-font-weight-normal: 400;
			--cassiopeia-font-weight-headings: 700;';
        }
    } elseif ($paramsFontScheme === 'system') {
        $fontStylesBody    = $this->params->get('systemFontBody', '');
        $fontStylesHeading = $this->params->get('systemFontHeading', '');

        if ($fontStylesBody) {
            $fontStyles = '--cassiopeia-font-family-body: ' . $fontStylesBody . ';
            --cassiopeia-font-weight-normal: 400;';
        }
        if ($fontStylesHeading) {
            $fontStyles .= '--cassiopeia-font-family-headings: ' . $fontStylesHeading . ';
    		--cassiopeia-font-weight-headings: 700;';
        }
    } else {
        $wa->registerAndUseStyle('fontscheme.current', $paramsFontScheme, ['version' => 'auto'], ['rel' => 'lazy-stylesheet']);
        $this->getPreloadManager()->preload($wa->getAsset('style', 'fontscheme.current')->getUri() . '?' . $this->getMediaVersion(), ['as' => 'style']);
    }
}

// Enable assets
$wa->usePreset('template.cassiopeia.' . ($this->direction === 'rtl' ? 'rtl' : 'ltr'))
    ->useStyle('template.active.language')
    ->registerAndUseStyle($assetColorName, 'global/' . $paramsColorName . '.css')
    ->useStyle('template.user')
    ->useScript('template.user')
    ->addInlineStyle(":root {
		--hue: 214;
		--template-bg-light: #f0f4fb;
		--template-text-dark: #495057;
		--template-text-light: #ffffff;
		--template-link-color: var(--link-color);
		--template-special-color: #001B4C;
		$fontStyles
	}");

// Override 'template.active' asset to set correct ltr/rtl dependency
$wa->registerStyle('template.active', '', [], [], ['template.cassiopeia.' . ($this->direction === 'rtl' ? 'rtl' : 'ltr')]);

// Logo file or site title param
if ($this->params->get('logoFile')) {
    $logo = HTMLHelper::_('image', Uri::root(false) . htmlspecialchars($this->params->get('logoFile'), ENT_QUOTES), $sitename, ['loading' => 'eager', 'decoding' => 'async'], false, 0);
} elseif ($this->params->get('siteTitle')) {
    $logo = '<span title="' . $sitename . '">' . htmlspecialchars($this->params->get('siteTitle'), ENT_COMPAT, 'UTF-8') . '</span>';
} else {
    $logo = HTMLHelper::_('image', 'logo.svg', $sitename, ['class' => 'logo d-inline-block', 'loading' => 'eager', 'decoding' => 'async'], true, 0);
}

$hasClass = '';

if ($this->countModules('sidebar-left', true)) {
    $hasClass .= ' has-sidebar-left';
}

if ($this->countModules('sidebar-right', true)) {
    $hasClass .= ' has-sidebar-right';
}

// Container
$wrapper = $this->params->get('fluidContainer') ? 'wrapper-fluid' : 'wrapper-static';

$this->setMetaData('viewport', 'width=device-width, initial-scale=1');

$stickyHeader = $this->params->get('stickyHeader') ? 'position-sticky sticky-top' : '';

// Defer fontawesome for increased performance. Once the page is loaded javascript changes it to a stylesheet.
$wa->getAsset('style', 'fontawesome')->setAttribute('rel', 'lazy-stylesheet');
?>
<!DOCTYPE html>
<html lang="<?php echo $this->language; ?>" dir="<?php echo $this->direction; ?>">

<head>
    <jdoc:include type="metas" />
    <jdoc:include type="styles" />
    <jdoc:include type="scripts" />
</head>

<body class="site <?php echo $option
    . ' ' . $wrapper
    . ' view-' . $view
    . ($layout ? ' layout-' . $layout : ' no-layout')
    . ($task ? ' task-' . $task : ' no-task')
    . ($itemid ? ' itemid-' . $itemid : '')
    . ($pageclass ? ' ' . $pageclass : '')
    . $hasClass
    . ($hermesHome ? ' hermes-home' : '')
    . (($hermesUtilityPage || $hermesUtilityManage) ? ' hermes-utility' : '')
    . ($this->direction == 'rtl' ? ' rtl' : '');
?>">
    <header class="header container-header full-width<?php echo $stickyHeader ? ' ' . $stickyHeader : ''; ?>">

        <?php if ($this->countModules('topbar')) : ?>
            <div class="container-topbar">
                <jdoc:include type="modules" name="topbar" style="none" />
            </div>
        <?php endif; ?>

        <?php if ($this->countModules('below-top')) : ?>
            <div class="grid-child container-below-top">
                <jdoc:include type="modules" name="below-top" style="none" />
            </div>
        <?php endif; ?>

        <?php if ($hermesHome) : ?>
            <div class="grid-child hermes-masthead">
                <a class="hermes-brand" href="<?php echo $this->baseurl; ?>/">HERMES</a>
            </div>
        <?php elseif ($this->params->get('brand', 1)) : ?>
            <div class="grid-child">
                <div class="navbar-brand">
                    <a class="brand-logo" href="<?php echo $this->baseurl; ?>/">
                        <?php echo $logo; ?>
                    </a>
                    <?php if ($this->params->get('siteDescription')) : ?>
                        <div class="site-description"><?php echo htmlspecialchars($this->params->get('siteDescription')); ?></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($hermesHome) : ?>
            <nav class="hermes-main-nav" aria-label="Navigazione principale">
                <ul>
                    <li class="current"><a href="<?php echo Route::_('index.php'); ?>" aria-current="page">Home</a></li>
                    <li><a href="<?php echo htmlspecialchars($eventsUrl, ENT_QUOTES, 'UTF-8'); ?>">Eventi</a></li>
                    <li><a href="<?php echo htmlspecialchars($archiveUrl, ENT_QUOTES, 'UTF-8'); ?>">Archivio</a></li>
                </ul>
            </nav>
        <?php elseif ($this->countModules('menu', true) || $this->countModules('search', true)) : ?>
            <div class="grid-child container-nav">
                <?php if ($this->countModules('menu', true)) : ?>
                    <jdoc:include type="modules" name="menu" style="none" />
                <?php endif; ?>
                <?php if ($this->countModules('search', true)) : ?>
                    <div class="container-search">
                        <jdoc:include type="modules" name="search" style="none" />
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </header>

    <div class="site-grid<?php echo $hermesHome ? ' hermes-home-grid' : ''; ?>">
        <?php if ($hermesHome) : ?>
            <div class="grid-child hermes-home-content">
                <section class="hermes-welcome" aria-labelledby="hermes-welcome-title">
                    <img class="hermes-welcome-logo" src="<?php echo Uri::root(false); ?>media/templates/site/cassiopeia/images/hermes-logo.png" alt="Logo HERMES" width="320" height="128" fetchpriority="high">
                    <div class="hermes-welcome-copy">
                        <h1 id="hermes-welcome-title">Benvenuti in HERMES</h1>
                        <p>Piattaforma per il supporto alle attività della sala di monitoraggio</p>
                    </div>
                </section>
            </div>
            <div class="grid-child hermes-home-cards-wrap">
                <section class="hermes-home-cards" aria-label="Funzioni principali">
                    <article class="hermes-home-card">
                        <h2><a class="hermes-home-card-title" href="<?php echo htmlspecialchars($eventsUrl, ENT_QUOTES, 'UTF-8'); ?>">Eventi sismologici</a></h2>
                        <p>Consulta gli eventi registrati</p>
                        <a class="hermes-home-button" href="<?php echo htmlspecialchars($eventsUrl, ENT_QUOTES, 'UTF-8'); ?>">Apri</a>
                    </article>
                    <article class="hermes-home-card">
                        <h2><a class="hermes-home-card-title" href="<?php echo htmlspecialchars($toolsUrl, ENT_QUOTES, 'UTF-8'); ?>">Utilità</a></h2>
                        <p>Materiale utile (Manuali, Procedure, Pubblicazioni ed altro)</p>
                        <a class="hermes-home-button" href="<?php echo htmlspecialchars($toolsUrl, ENT_QUOTES, 'UTF-8'); ?>">Apri</a>
                    </article>
                </section>
            </div>
        <?php endif; ?>
        <?php if ($this->countModules('banner', true)) : ?>
            <div class="container-banner full-width">
                <jdoc:include type="modules" name="banner" style="none" />
            </div>
        <?php endif; ?>

        <?php if ($this->countModules('top-a', true)) : ?>
            <div class="grid-child container-top-a">
                <jdoc:include type="modules" name="top-a" style="card" />
            </div>
        <?php endif; ?>

        <?php if ($this->countModules('top-b', true)) : ?>
            <div class="grid-child container-top-b">
                <jdoc:include type="modules" name="top-b" style="card" />
            </div>
        <?php endif; ?>

        <?php if ($this->countModules('sidebar-left', true)) : ?>
            <div class="grid-child container-sidebar-left">
                <jdoc:include type="modules" name="sidebar-left" style="card" />
            </div>
        <?php endif; ?>

        <?php if (!$hermesHome) : ?>
        <div class="grid-child container-component">
            <jdoc:include type="modules" name="breadcrumbs" style="none" />
            <jdoc:include type="modules" name="main-top" style="card" />
            <jdoc:include type="message" />
            <main>
                <?php if ($hermesUtilityPage || $hermesUtilityManage) : ?>
                    <div class="hermes-utility-page">
                        <div class="hermes-utility-heading">
                            <div>
                                <p class="hermes-utility-eyebrow">Area riservata al materiale operativo</p>
                                <h1><?php echo $hermesUtilityManage ? 'Gestione utilità' : 'Utilità'; ?></h1>
                                <p><?php echo $hermesUtilityManage
                                    ? 'Inserisci e organizza manuali, procedure, pubblicazioni e altri materiali.'
                                    : 'Manuali, procedure e documentazione per le attività della sala di monitoraggio.'; ?></p>
                            </div>
                            <a class="hermes-utility-secondary" href="<?php echo Route::_('index.php?hermes_utilita=1'); ?>">Torna alle utilità</a>
                        </div>

                        <?php if ($hermesUtilityManage) : ?>
                            <section class="hermes-utility-manage" aria-labelledby="hermes-utility-manage-title">
                                <h2 id="hermes-utility-manage-title">Gestisci i contenuti</h2>
                                <p>La gestione utilizza gli strumenti Joomla e rispetta i permessi assegnati al tuo account.</p>
                                <?php if ($canManageUtilities) : ?>
                                    <div class="hermes-utility-grid">
                                        <a class="hermes-utility-card" href="<?php echo Uri::root(false); ?>administrator/index.php?option=com_content&amp;view=article&amp;layout=edit">
                                            <span class="hermes-utility-card-kicker">Nuovo materiale</span>
                                            <strong>Aggiungi un contenuto</strong>
                                            <span>Crea una scheda e inserisci descrizione, link o allegati.</span>
                                        </a>
                                        <a class="hermes-utility-card" href="<?php echo Uri::root(false); ?>administrator/index.php?option=com_content&amp;view=articles">
                                            <span class="hermes-utility-card-kicker">Contenuti</span>
                                            <strong>Modifica i materiali</strong>
                                            <span>Consulta, aggiorna o archivia i contenuti già pubblicati.</span>
                                        </a>
                                        <a class="hermes-utility-card" href="<?php echo Uri::root(false); ?>administrator/index.php?option=com_categories&amp;view=category&amp;layout=edit&amp;extension=com_content">
                                            <span class="hermes-utility-card-kicker">Nuova sezione</span>
                                            <strong>Crea una sezione</strong>
                                            <span>Aggiungi una sottocategoria sotto “Utilità” per raggruppare i materiali.</span>
                                        </a>
                                        <a class="hermes-utility-card" href="<?php echo Uri::root(false); ?>administrator/index.php?option=com_categories&amp;view=categories&amp;extension=com_content">
                                            <span class="hermes-utility-card-kicker">Organizzazione</span>
                                            <strong>Gestisci le sezioni</strong>
                                            <span>Rinomina o riordina Manuali, Procedure, Turnisti e le altre categorie.</span>
                                        </a>
                                    </div>
                                    <div class="hermes-utility-note">
                                        <strong>Come iniziare:</strong> crea la categoria principale “Utilità” con alias <code>utilita</code>; poi aggiungi le sezioni come sue sottocategorie. Quando crei un articolo, seleziona la sezione corrispondente.
                                    </div>
                                <?php else : ?>
                                    <div class="hermes-utility-note">
                                        Per inserire o modificare i materiali serve un account Joomla abilitato alla gestione dei contenuti. Contatta un amministratore per ottenere i permessi.
                                    </div>
                                <?php endif; ?>
                            </section>
                        <?php else : ?>
                            <?php if ($hermesUtilityRoot && $hermesUtilityCategories) : ?>
                                <div class="hermes-utility-grid">
                                    <?php foreach ($hermesUtilityCategories as $category) : ?>
                                        <section class="hermes-utility-card hermes-utility-section">
                                            <h2><?php echo htmlspecialchars($category->title, ENT_QUOTES, 'UTF-8'); ?></h2>
                                            <?php if (trim(strip_tags((string) $category->description)) !== '') : ?>
                                                <p><?php echo htmlspecialchars(trim(strip_tags((string) $category->description)), ENT_QUOTES, 'UTF-8'); ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($hermesUtilityArticles[$category->id])) : ?>
                                                <ul class="hermes-utility-articles">
                                                    <?php foreach ($hermesUtilityArticles[$category->id] as $article) : ?>
                                                        <li>
                                                            <a href="<?php echo Route::_('index.php?option=com_content&view=article&id=' . (int) $article->id); ?>">
                                                                <?php echo htmlspecialchars($article->title, ENT_QUOTES, 'UTF-8'); ?>
                                                            </a>
                                                            <?php
                                                            $articleIntro = trim((string) $article->introtext);
                                                            ?>
                                                            <?php if (trim(strip_tags($articleIntro)) !== '') : ?>
                                                                <div class="hermes-utility-article-intro">
                                                                    <?php echo HTMLHelper::_('content.prepare', $articleIntro); ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php else : ?>
                                                <p class="hermes-utility-empty">Non ci sono ancora materiali in questa sezione.</p>
                                            <?php endif; ?>
                                        </section>
                                    <?php endforeach; ?>
                                </div>
                            <?php else : ?>
                                <div class="hermes-utility-grid hermes-utility-suggestions">
                                    <?php foreach (['Manuali', 'Procedure', 'Materiale per turnisti', 'Pubblicazioni', 'Altro'] as $suggestedSection) : ?>
                                        <section class="hermes-utility-card hermes-utility-section">
                                            <h2><?php echo htmlspecialchars($suggestedSection, ENT_QUOTES, 'UTF-8'); ?></h2>
                                            <p>Sezione pronta per essere organizzata. I materiali appariranno qui quando sarà creata la categoria corrispondente.</p>
                                        </section>
                                    <?php endforeach; ?>
                                </div>
                                <div class="hermes-utility-note">
                                    <strong>Personalizza le sezioni quando vuoi.</strong>
                                    <p>Crea la categoria principale “Utilità” con alias <code>utilita</code>, poi aggiungi le sottocategorie che ti servono. Potrai crearne altre in qualsiasi momento.</p>
                                    <?php if ($canManageUtilities) : ?>
                                        <a class="hermes-utility-button" href="<?php echo Route::_('index.php?hermes_utilita_gestione=1'); ?>">Apri la gestione</a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (!$hermesUtilityManage) : ?>
                            <div class="hermes-utility-footer">
                                <span>Puoi aggiungere nuove sezioni quando ne hai bisogno.</span>
                                <a class="hermes-utility-button" href="<?php echo Route::_('index.php?hermes_utilita_gestione=1'); ?>">Gestisci materiali</a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else : ?>
                    <jdoc:include type="component" />
                <?php endif; ?>
            </main>
            <jdoc:include type="modules" name="main-bottom" style="card" />
        </div>

        <?php endif; ?>

        <?php if (!$hermesHome && $this->countModules('sidebar-right', true)) : ?>
            <div class="grid-child container-sidebar-right">
                <jdoc:include type="modules" name="sidebar-right" style="card" />
            </div>
        <?php endif; ?>

        <?php if ($this->countModules('bottom-a', true)) : ?>
            <div class="grid-child container-bottom-a">
                <jdoc:include type="modules" name="bottom-a" style="card" />
            </div>
        <?php endif; ?>

        <?php if ($this->countModules('bottom-b', true)) : ?>
            <div class="grid-child container-bottom-b">
                <jdoc:include type="modules" name="bottom-b" style="card" />
            </div>
        <?php endif; ?>
    </div>

    <?php if ($this->countModules('footer', true)) : ?>
        <footer class="container-footer footer full-width">
            <div class="grid-child">
                <jdoc:include type="modules" name="footer" style="none" />
            </div>
        </footer>
    <?php endif; ?>

    <?php if ($this->params->get('backTop') == 1) : ?>
        <a href="#top" id="back-top" class="back-to-top-link" aria-label="<?php echo Text::_('TPL_CASSIOPEIA_BACKTOTOP'); ?>">
            <span class="icon-arrow-up icon-fw" aria-hidden="true"></span>
        </a>
    <?php endif; ?>

    <jdoc:include type="modules" name="debug" style="none" />
</body>

</html>
