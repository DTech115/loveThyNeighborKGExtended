<?php
// Diti Nesimi 
// page for settings [cart weight & the dropdown choices]
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // carries the confirmation message across the redirect after a change
}
require_once(__DIR__ . '/database/dbSettings.php');

$self = strtok($_SERVER['REQUEST_URI'], '?');

// the dropdown lists that can be edited here: list_key => heading shown
$lists = [
    'retail_store' => 'Retail stores',
    'retail_category' => 'Retail categories',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $key    = $_POST['list_key'] ?? '';
    $msg    = ['error', 'Nothing was changed.'];

    if ($action === 'save_cart') {
        $in = trim((string)($_POST['cart_weight'] ?? ''));
        if (preg_match('/^\d{1,3}(\.\d{1,2})?$/', $in) !== 1 || (float)$in <= 0) {
            $msg = ['error', 'Enter a cart weight above 0 lbs, with up to 2 decimals.'];
        } elseif (setSetting('cart_weight', (string)(float)$in)) {
            $msg = ['ok', 'Cart weight saved: ' . (float)$in . ' lbs. Entries saved before now keep the weight they were entered with.'];
        } else {
            $msg = ['error', 'The cart weight was not saved because the database could not be reached.'];
        }
    } elseif ($action === 'add_option' && is_string($key) && isset($lists[$key])) {
        $label = trim((string)($_POST['label'] ?? ''));
        if ($label === '' || strlen($label) > 100) {
            $msg = ['error', 'Enter a name up to 100 characters.'];
        } else {
            $result = addSettingOption($key, $label);
            if ($result === true) {
                $msg = ['ok', 'Added ' . $label . ' to ' . strtolower($lists[$key]) . '.'];
            } elseif ($result === 'duplicate') {
                $msg = ['error', $label . ' is already on that list.'];
            } else {
                $msg = ['error', 'It was not added because the database could not be reached.'];
            }
        }
    } elseif ($action === 'remove_option' && is_string($key) && isset($lists[$key])) {
        $optionId = filter_var($_POST['option_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $result = ($optionId !== false) ? removeSettingOption($optionId, $key) : false;
        if ($result === true) {
            $msg = ['ok', 'Removed. Entries already saved keep their original choice.'];
        } elseif ($result === 'denied') {
            $msg = ['error', 'It was not removed because the database account is not allowed to delete. Ask whoever manages the database to give it DELETE permission on the setting_options table.'];
        } else {
            $msg = ['error', 'It was not removed because of a database problem.'];
        }
    }

    $_SESSION['settings_notice'] = $msg;
    if (!headers_sent()) {
        header('Location: ' . $self);
        exit;
    }
}

// the message from the change that was just made, shown once
$notice = $_SESSION['settings_notice'] ?? null;
unset($_SESSION['settings_notice']);

$cartShown = (string)(float)getSetting('cart_weight', '56');
$rows = [];
foreach ($lists as $listKey => $title) {
    $rows[$listKey] = getSettingOptionRows($listKey);
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Foodway | Love Thy Neighbor Community Food Pantry</title>
        <link rel="stylesheet" href="css/layoutInfo.css">
        <link rel="stylesheet" href="header.css">
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@300;400;500;700&display=swap" rel="stylesheet">
        <style>* { font-family: Quicksand, sans-serif; }</style>
    </head>
<body class="bg-gray-100">
<div class="min-h-screen flex flex-col">
<?php
$isFoodwayPage = true;
require_once('header.php');
?>
    <div class="px-6 pt-4">
        <p style="font-size: 32px; text-align:center;">Settings</p>
    </div>

<?php if ($notice): ?>
    <div role="status" class="w-full max-w-3xl mx-auto px-6 pt-4">
        <p class="rounded-2xl px-6 py-4 text-xl font-bold <?= $notice[0] === 'ok' ? 'bg-green-100 text-green-900' : 'bg-red-100 text-red-900' ?>">
            <?= htmlspecialchars($notice[1]) ?></p>
    </div>
<?php endif; ?>

    <div class="w-full max-w-3xl mx-auto px-6 py-6 flex flex-col gap-6">

        <!-- cart weight -->
        <form method="post" class="rounded-2xl bg-white border-2 border-gray-300 p-6">
            <input type="hidden" name="action" value="save_cart">
            <label for="cart_weight" class="block text-2xl font-bold text-gray-900">Cart weight (lbs)</label>
            <p class="text-lg text-gray-600 mb-3">Subtracted from the scale weight when "Cart used" is chosen. A new weight applies to new entries only.</p>
            <div class="flex gap-3">
                <input id="cart_weight" name="cart_weight" type="text" inputmode="decimal" autocomplete="off"
                        value="<?= htmlspecialchars($cartShown) ?>"
                        class="flex-1 min-w-0 rounded-2xl border-2 border-gray-300 px-6 py-3 text-3xl font-bold text-gray-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-700">
                <button type="submit"
                        class="h-16 px-8 rounded-2xl bg-green-700 text-white text-2xl font-bold focus:outline-none focus-visible:ring-4 focus-visible:ring-green-900">Save</button>
            </div>
        </form>

        <!-- one box per dropdown list -->
        <?php foreach ($lists as $listKey => $title): ?>
        <section class="rounded-2xl bg-white border-2 border-gray-300 p-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-3"><?= htmlspecialchars($title) ?></h2>

            <ul class="flex flex-col gap-2 mb-4">
                <?php foreach ($rows[$listKey] as $r): ?>
                <li class="flex items-center justify-between gap-3 rounded-xl border-2 border-gray-200 px-4 py-2">
                    <span class="text-xl text-gray-900"><?= htmlspecialchars($r['label']) ?></span>
                    <form method="post"
                            onsubmit="return confirm(<?= htmlspecialchars(json_encode('Remove ' . $r['label'] . ' from the list? Entries already saved keep it.'), ENT_QUOTES) ?>);">
                        <input type="hidden" name="action" value="remove_option">
                        <input type="hidden" name="list_key" value="<?= htmlspecialchars($listKey) ?>">
                        <input type="hidden" name="option_id" value="<?= (int)$r['option_id'] ?>">
                        <button type="submit"
                                class="h-12 px-5 rounded-xl border-2 border-red-300 text-red-700 text-lg font-bold focus:outline-none focus-visible:ring-4 focus-visible:ring-red-400">Remove</button>
                    </form>
                </li>
                <?php endforeach; ?>
                <?php if (!$rows[$listKey]): ?>
                <li class="text-lg text-gray-500">Nothing on this list yet.</li>
                <?php endif; ?>
            </ul>

            <form method="post" class="flex gap-3">
                <input type="hidden" name="action" value="add_option">
                <input type="hidden" name="list_key" value="<?= htmlspecialchars($listKey) ?>">
                <input type="text" name="label" maxlength="100" autocomplete="off" placeholder="Add a name"
                        aria-label="Add to <?= htmlspecialchars($title) ?>"
                        class="flex-1 min-w-0 rounded-2xl border-2 border-gray-300 px-6 py-3 text-2xl text-gray-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-700">
                <button type="submit"
                        class="h-16 px-8 rounded-2xl bg-green-700 text-white text-2xl font-bold focus:outline-none focus-visible:ring-4 focus-visible:ring-green-900">Add</button>
            </form>
        </section>
        <?php endforeach; ?>

    </div>
</main>
</div>
</body>
</html>