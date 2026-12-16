<?php

declare(strict_types=1);

namespace AdminZone;

/**
 * AdminZone - Hlavní strana: rozcestník k přiřazení externích účtů.
 *
 * @author     Vítězslav Dvořák <vitex@arachne.cz>
 * @copyright  2015-2026 Spoje.Net
 */

require_once 'includes/Init.php';

$oPage->onlyForLogged();

$oPage->addToHeader(new ui\PageTop(_('AdminZone')));

$server = $oUser->getServerInfo();
$oPage->container->addItem(new \Ease\Html\H1Tag(_('External accounts')));
$oPage->container->addItem(new \Ease\Html\PTag(
    _('Pair accounts of external services with AbraFlexi customers (EXT:id).'),
    ['class' => 'lead'],
));
$oPage->container->addItem(new \Ease\Html\DivTag(
    '<span><i class="fa fa-server"></i> ' . htmlspecialchars($server['host']) . '</span>'
    . '<span><i class="fa fa-building"></i> <strong>' . htmlspecialchars($server['companyName']) . '</strong>'
    . ($server['companyName'] !== $server['company'] ? ' (' . htmlspecialchars($server['company']) . ')' : '') . '</span>',
    ['class' => 'az-server', 'role' => 'status'],
));

$ledger = new \Ease\Html\UlTag(null, ['class' => 'az-ledger']);

foreach (ExtIdRegistry::all() as $key => $service) {
    $ledger->addItem(new \Ease\Html\LiTag([
        new \Ease\Html\H2Tag('<i class="fa ' . $service->icon() . '"></i> ' . $service->title()),
        new \Ease\Html\ATag('extids.php?service=' . $key, _('Open'), ['class' => 'btn btn-line', 'aria-label' => _('Open') . ' ' . $service->title()]),
    ]));
}

$oPage->container->addItem($ledger);
$oPage->container->addItem(new \Ease\Html\DivTag([
    new \Ease\Html\ATag('clients.php', '<i class="fa fa-users"></i> ' . _('Clients'), ['class' => 'btn btn-glow']),
    new \Ease\Html\ATag(
        \Ease\Shared::cfg('ABRAFLEXI_URL') . '/c/' . \Ease\Shared::cfg('ABRAFLEXI_COMPANY'),
        '<i class="fa fa-arrow-up-right-from-square"></i> ' . _('AbraFlexi'),
        ['class' => 'btn btn-line'],
    ),
], ['class' => 'az-actions']));

$oPage->addItem(new ui\PageBottom());

$oPage->draw();
