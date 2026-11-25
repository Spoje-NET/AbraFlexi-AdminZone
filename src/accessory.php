<?php

declare(strict_types=1);

/**
 * This file is part of the AdminZone package
 *
 * https://github.com/VitexSoftware/AbraFlexi-AdminZone
 *
 * (c) Vítězslav Dvořák <http://vitexsoftware.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace AdminZone;

require_once 'includes/Init.php';

/**
 * Add or remove a relation of a pricelist item, then return to the item.
 */
$oPage->onlyForLogged();

$itemId = (int) ($_POST['id'] ?? 0);
$error = null;

if (!$oPage->isPosted() || $itemId <= 0 || !CsrfToken::isValid($_POST[CsrfToken::FIELD] ?? null)) {
    http_response_code(403);

    exit;
}

try {
    $cenik = new \AbraFlexi\Cenik($itemId, ['nativeTypes' => false]);
    $code = trim((string) $cenik->getDataValue('kod'));
    $all = ProductAccessories::fetch();

    if ($code === '') {
        $error = _('The pricelist item was not found.');
    } elseif (($_POST['action'] ?? '') === 'remove') {
        // Only a relation of this very item: the id from the form is not trusted
        $relationId = (int) ($_POST['relation'] ?? 0);
        $own = array_filter($all, static fn (array $relation): bool => $relation['id'] === $relationId
            && \in_array(mb_strtoupper($code), [mb_strtoupper($relation['main']), mb_strtoupper($relation['accessory'])], true));
        $error = $own !== [] && ProductAccessories::remove($relationId) ? null : _('The relation was not removed');
    } else {
        $other = trim(\is_string($_POST['code'] ?? null) ? $_POST['code'] : '');
        $required = !empty($_POST['required']);
        [$main, $accessory] = ($_POST['side'] ?? '') === 'accessory' ? [$code, $other] : [$other, $code];
        $error = ProductAccessories::problem($main, $accessory, $required, $all);

        if ($error === null) {
            $found = (new \AbraFlexi\RO(null, ['evidence' => 'cenik', 'nativeTypes' => false]))
                ->getColumnsFromAbraFlexi(['id'], ['kod' => $other, 'limit' => 1]);
            $error = empty($found) ? sprintf(_('The pricelist has no item %s'), $other) : null;
        }

        if ($error === null && !ProductAccessories::add($main, $accessory, $required)) {
            $error = _('The relation was not saved');
        }
    }
} catch (\AbraFlexi\Exception $exc) {
    error_log('AdminZone accessory failed: '.$exc->getMessage());
    $error = _('AbraFlexi did not accept the change');
}

if ($error !== null) {
    // Shown by the page of the item after the redirect
    $_SESSION['accessory_error'] = $error;
}

header('Location: pricelistitem.php?id='.$itemId);
