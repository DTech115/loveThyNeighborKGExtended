<?php
// Diti Nesimi 
// page for FRFB deliveries [food in]
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // remembers which entries this browser saved, for the previous entry button
}
require_once(__DIR__ . '/database/dbSettings.php');
require_once(__DIR__ . '/database/dbFRFB.php');

$cartWeight = (float)getSetting('cart_weight', '56'); // lbs, changed on the Settings page
$self = strtok($_SERVER['REQUEST_URI'], '?');
$notice = null;   // [ 'ok' | 'error', message ]
$editId = null;   // entry_id being edited, or null for a new entry
$editInfo = '';
$start = null;   // what the form opens with. an earlier entry or what was typed before a failed save

// entries this browser session has saved, oldest first. prev/newer walk this list, & only
// entries on it can be opened for editing. kept apart from the other pages' lists so
// previous here never lands on another page's entry
$history = array_map('intval', $_SESSION['FRFB_history'] ?? []);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoice  = trim((string)($_POST['invoice_number'] ?? ''));
    $usdaIn   = trim((string)($_POST['usda_weight'] ?? ''));
    $nonIn    = trim((string)($_POST['nonusda_weight'] ?? ''));
    $usdaIn   = ($usdaIn === '') ? '0' : $usdaIn; // a weight that was not entered counts as 0
    $nonIn    = ($nonIn === '') ? '0' : $nonIn;
    $cartIn   = $_POST['cart_applied'] ?? '';
    $entryIn  = $_POST['entry_id'] ?? '';
    $postedId = ($entryIn === '') ? null : filter_var($entryIn, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $editOk   = $postedId === null || in_array($postedId, $history, true); // only this session's own entries

    $invoiceOk = preg_match('/^\d{1,12}$/', $invoice) === 1;
    $weightRe  = '/^\d{1,5}(\.\d{1,2})?$/';
    // at least one of the two weights has to be entered
    $weightsOk = preg_match($weightRe, $usdaIn) === 1 && preg_match($weightRe, $nonIn) === 1
                && ((float)$usdaIn > 0 || (float)$nonIn > 0);
    // the cart can only be 0 or the real cart weight, any other number is rejected
    $cart = (is_numeric($cartIn) && in_array((float)$cartIn, [0.0, (float)$cartWeight], true)) ? (float)$cartIn : null;
    // the cart is subtracted from each weight that was entered, so each has to be heavier than the cart
    $cartOk = $cart !== null
            && ((float)$usdaIn == 0 || (float)$usdaIn > $cart)
            && ((float)$nonIn == 0 || (float)$nonIn > $cart);

    $id   = false;
    $verb = '';
    if (!$invoiceOk || !$weightsOk || !$cartOk || !$editOk) {
        $notice = ['error', 'Missing or invalid entry. Please enter it again.'];
    } elseif ($postedId !== null) {
        // editing an earlier entry: overwrite that one row, never add a new one
        if (getFRFBEntry($postedId) !== null && updateFRFB($postedId, $invoice, $usdaIn, $nonIn, $cart)) {
            $id   = $postedId;
            $verb = 'updated';
        } else {
            $notice = ['error', 'The changes were not saved because the database could not be reached. Tell a coordinator, then try again.'];
        }
    } else {
        $id = addFRFB($invoice, $usdaIn, $nonIn, $cart);
        if ($id !== false) {
            $history[] = $id;
            $_SESSION['FRFB_history'] = array_slice($history, -25);
            $verb = 'saved';
        } else {
            $notice = ['error', 'The entry was not saved because the database could not be reached. Tell a coordinator, then enter it again.'];
        }
    }
    if ($id !== false) {
        header('Location: ' . $self . '?' . $verb . '=' . $id);
        exit;
    }

    // keep what was typed & stay on the same entry if one was being edited so a retry never makes a duplicate
    $start = [
        'invoice' => preg_replace('/\D/', '', $invoice),
        'usda'    => ($usdaIn === '0') ? '' : preg_replace('/[^0-9.]/', '', $usdaIn),
        'nonusda' => ($nonIn === '0') ? '' : preg_replace('/[^0-9.]/', '', $nonIn),
        'cart'    => is_numeric($cartIn) ? ((float)$cartIn > 0 ? 'yes' : 'no') : null,
    ];
    if (is_int($postedId) && $editOk) {
        $editId   = $postedId;
        $editInfo = 'your changes are not saved yet';
    }
} else {
    // show what was just saved or changed so volunteers can catch a typo right away
    foreach (['saved' => 'Saved', 'updated' => 'Updated'] as $key => $label) {
        if (isset($_GET[$key])) {
            $row = getFRFBEntry((int)$_GET[$key]);
            if ($row) {
                $parts = [];
                if ((float)$row['usda_weight'] > 0) {
                    $parts[] = 'USDA ' . (float)$row['usda_total'] . ' lbs';
                }
                if ((float)$row['nonusda_weight'] > 0) {
                    $parts[] = 'non-USDA ' . (float)$row['nonusda_total'] . ' lbs';
                }
                $notice = ['ok', $label . ': invoice ' . $row['invoice_number'] . ', ' . implode(', ', $parts) . '.'];
            }
        }
    }

    // open an earlier entry for editing
    if (isset($_GET['edit'])) {
        $eid = (int)$_GET['edit'];
        $row = in_array($eid, $history, true) ? getFRFBEntry($eid) : null;
        if ($row) {
            // 84.00 shows as 84, and a weight that was not entered shows blank
            $fmt = function ($w) {
                $w = (float)$w;
                return $w == 0 ? '' : rtrim(rtrim(number_format($w, 2, '.', ''), '0'), '.');
            };
            $start = [
                'invoice' => (string)$row['invoice_number'],
                'usda'    => $fmt($row['usda_weight']),
                'nonusda' => $fmt($row['nonusda_weight']),
                'cart'    => ((float)$row['cart_applied'] > 0) ? 'yes' : 'no',
            ];
            $editId   = $eid;
            $editInfo = 'invoice ' . $row['invoice_number'] . ', saved ' . date('M j, g:i a', strtotime($row['entry_date']));
        } else {
            $notice = ['error', 'That entry could not be opened.'];
        }
    }
}

// prev/newer targets walk this session's history around the entry being edited,
// or start from the most recent entry when this is a new entry
$pos = ($editId !== null) ? array_search($editId, $history, true) : false;
if ($pos !== false) {
    $olderId = $history[$pos - 1] ?? null;
    $newerId = $history[$pos + 1] ?? null;
} else {
    $olderId = $history ? end($history) : null;
    $newerId = null;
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
        <p style="font-size: 32px; text-align:center;">FRFB • Food In</p>
    </div>

<?php if ($notice): ?>
    <div role="status" class="w-full max-w-5xl mx-auto px-6 pt-4">
        <p class="rounded-2xl px-6 py-4 text-xl font-bold <?= $notice[0] === 'ok' ? 'bg-green-100 text-green-900' : 'bg-red-100 text-red-900' ?>">
            <?= htmlspecialchars($notice[1]) ?></p>
    </div>
<?php endif; ?>

<?php if ($editId !== null): ?>
    <div class="w-full max-w-5xl mx-auto px-6 pt-4">
        <p class="rounded-2xl px-6 py-4 text-xl font-bold bg-amber-100 text-amber-900">
            Editing an earlier entry<?= $editInfo !== '' ? ' (' . htmlspecialchars($editInfo) . ')' : '' ?>.</p>
    </div>
<?php endif; ?>

    <form id="foodInForm" method="post" class="w-full max-w-5xl mx-auto px-6 py-6">
        <input type="hidden" name="invoice_number" id="in_invoice">
        <input type="hidden" name="usda_weight" id="in_usda">
        <input type="hidden" name="nonusda_weight" id="in_nonusda">
        <input type="hidden" name="cart_applied" id="in_cart">
        <input type="hidden" name="entry_id" value="<?= $editId !== null ? (int)$editId : '' ?>">

        <div class="grid gap-6 md:grid-cols-2">

            <!-- Left: what the volunteer is filling in -->
            <div class="flex flex-col gap-5">

                <button type="button" data-field="invoice"
                        class="field w-full text-left rounded-2xl bg-white border-2 border-gray-300 px-6 py-4 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-700">
                    <span class="block text-lg text-gray-600">Invoice number</span>
                    <span id="val_invoice" class="block text-5xl font-bold text-gray-900 min-h-[3.5rem]"></span>
                </button>

                <button type="button" data-field="usda"
                        class="field w-full text-left rounded-2xl bg-white border-2 border-gray-300 px-6 py-4 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-700">
                    <span class="block text-lg text-gray-600">Weight USDA [lbs]</span>
                    <span id="val_usda" class="block text-5xl font-bold text-gray-900 min-h-[3.5rem]"></span>
                </button>

                <button type="button" data-field="nonusda"
                        class="field w-full text-left rounded-2xl bg-white border-2 border-gray-300 px-6 py-4 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-700">
                    <span class="block text-lg text-gray-600">Weight Non-USDA [lbs]</span>
                    <span id="val_nonusda" class="block text-5xl font-bold text-gray-900 min-h-[3.5rem]"></span>
                </button>

                <div>
                    <p class="text-lg text-gray-600 mb-2">Cart used?</p>
                    <div class="flex gap-3">
                        <button type="button" data-cart="yes"
                                class="cart flex-1 h-20 text-2xl font-bold rounded-2xl border-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-700">
                            Yes, cart [&minus;<?= (float)$cartWeight ?> lbs]</button>
                        <button type="button" data-cart="no"
                                class="cart flex-1 h-20 text-2xl font-bold rounded-2xl border-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-700">
                            No cart</button>
                    </div>
                </div>

                <div class="rounded-2xl bg-white border-2 border-gray-300 px-6 py-4">
                    <span class="block text-lg text-gray-600">Food weight</span>
                    <span id="val_total" class="block text-5xl font-bold text-gray-900 min-h-[3.5rem]"></span>
                    <p id="val_split" class="text-lg text-gray-600 min-h-[1.75rem]"></p>
                    <p id="msg" class="text-lg text-red-700 min-h-[1.75rem]" aria-live="polite"></p>
                </div>
            </div>

            <!-- Right: big number pad -->
            <div class="flex flex-col gap-3">
                <div class="grid grid-cols-3 gap-3" id="keypad">
                    <?php foreach (['1','2','3','4','5','6','7','8','9','.','0','back'] as $k): ?>
                        <button type="button" data-key="<?= $k ?>"
                                class="key h-24 text-4xl font-bold rounded-2xl bg-white border-2 border-gray-300 active:bg-gray-200 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-700"
                                <?= $k === 'back' ? 'aria-label="Delete last digit"' : '' ?>>
                            <?= $k === 'back' ? '&#9003;' : $k ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <button type="submit" id="saveBtn" disabled
                        class="h-24 text-3xl font-bold rounded-2xl bg-green-700 text-white disabled:bg-gray-300 disabled:text-gray-500 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-900">
                    <?= $editId !== null ? 'Save changes & return' : 'Save & start next entry' ?></button>

                <?php if ($olderId !== null || $editId !== null): ?>
                <div class="flex gap-3">
                    <?php if ($olderId !== null): ?>
                        <a href="<?= htmlspecialchars($self) ?>?edit=<?= (int)$olderId ?>"
                            class="flex-1 text-center py-4 text-xl font-bold rounded-2xl bg-white border-2 border-gray-300 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-700">&lsaquo; Previous entry</a>
                    <?php else: ?>
                        <span class="flex-1 text-center py-4 text-xl font-bold rounded-2xl bg-gray-200 text-gray-500 border-2 border-gray-200">&lsaquo; Previous entry</span>
                    <?php endif; ?>
                    <?php if ($editId !== null): ?>
                        <a href="<?= htmlspecialchars($self) ?><?= $newerId !== null ? '?edit=' . (int)$newerId : '' ?>"
                            class="flex-1 text-center py-4 text-xl font-bold rounded-2xl bg-white border-2 border-gray-300 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-700">
                            <?= $newerId !== null ? 'Newer entry &rsaquo;' : 'Back to new entry' ?></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </form>
</main>
</div>

<script>
const CART_WEIGHT = <?= json_encode((float)$cartWeight) ?>;
const START = <?= json_encode($start) ?>; // null for a new entry, the saved values when editing an earlier entry
const state = Object.assign({ active: 'invoice', invoice: '', usda: '', nonusda: '', cart: null }, START || {});

const $  = (s) => document.querySelector(s);
const $$ = (s) => document.querySelectorAll(s);

const ON  = ['bg-green-700', 'text-white', 'border-green-700'];
const OFF = ['bg-white', 'text-gray-900', 'border-gray-300'];

// the keypad types into whichever box is lit up
function press(key) {
    const f = state.active;
    let v = state[f];

    if (key === 'back') {
        v = v.slice(0, -1);
    } else if (key === '.') {
        if (f === 'invoice' || v.includes('.')) return;
        v = v === '' ? '0.' : v + '.';
    } else if (f === 'invoice') {
        if (v.length >= 12) return;
        v = v + key;
    } else {
        const [whole, dec] = v.split('.');
        if (dec !== undefined && dec.length >= 2) return;
        if (dec === undefined && whole.length >= 5) return;
        v = (v === '0') ? (key === '0' ? v : key) : v + key;
    }
    state[f] = v;
    render();
}

function render() {
    const usda = parseFloat(state.usda) || 0;
    const non  = parseFloat(state.nonusda) || 0;
    const cartApplied = state.cart === 'yes' ? CART_WEIGHT : 0;

    $('#val_invoice').textContent = state.invoice;
    $('#val_usda').textContent    = state.usda;
    $('#val_nonusda').textContent = state.nonusda;

    $$('.field').forEach(el => {
        const on = el.dataset.field === state.active;
        el.classList.toggle('ring-4', on);
        el.classList.toggle('ring-green-700', on);
        el.classList.toggle('border-green-700', on);
        el.classList.toggle('border-gray-300', !on);
    });
    $$('.cart').forEach(el => {
        const on = el.dataset.cart === state.cart;
        ON.forEach(c => el.classList.toggle(c, on));
        OFF.forEach(c => el.classList.toggle(c, !on));
    });

    // the cart comes off each weight that was entered, so each has to be heavier than the cart
    const usdaBad = usda > 0 && usda <= cartApplied;
    const nonBad  = non > 0 && non <= cartApplied;
    const weightsOk = (usda > 0 || non > 0) && !usdaBad && !nonBad;

    let msg = '';
    let total = '';
    let split = '';
    if (usdaBad) {
        msg = 'The USDA weight is not more than the ' + CART_WEIGHT + ' lb cart. Check the weight, or choose No cart.';
    } else if (nonBad) {
        msg = 'The non-USDA weight is not more than the ' + CART_WEIGHT + ' lb cart. Check the weight, or choose No cart.';
    }
    if (state.cart !== null && weightsOk) {
        const u = usda > 0 ? usda - cartApplied : 0;
        const n = non > 0 ? non - cartApplied : 0;
        total = Number((u + n).toFixed(2)) + ' lbs';
        split = 'USDA ' + Number(u.toFixed(2)) + ' lbs, non-USDA ' + Number(n.toFixed(2)) + ' lbs';
    }
    $('#val_total').textContent = total;
    $('#val_split').textContent = split;
    $('#msg').textContent = msg;

    $('#saveBtn').disabled = !(state.invoice !== '' && weightsOk && state.cart !== null);

    $('#in_invoice').value  = state.invoice;
    $('#in_usda').value     = state.usda === '' ? '0' : state.usda.replace(/\.$/, '');    // a trailing "." would be rejected
    $('#in_nonusda').value  = state.nonusda === '' ? '0' : state.nonusda.replace(/\.$/, '');
    $('#in_cart').value     = cartApplied;
}

$$('.key').forEach(el => el.addEventListener('click', () => press(el.dataset.key)));
$$('.field').forEach(el => el.addEventListener('click', () => { state.active = el.dataset.field; render(); }));
$$('.cart').forEach(el => el.addEventListener('click', () => { state.cart = el.dataset.cart; render(); }));

document.addEventListener('keydown', (e) => {
    if (/^[0-9.]$/.test(e.key)) { e.preventDefault(); press(e.key); }
    else if (e.key === 'Backspace') { e.preventDefault(); press('back'); }
});

// One tap, one entry: lock the button once the form is on its way.
$('#foodInForm').addEventListener('submit', () => { $('#saveBtn').disabled = true; });

render();
</script>
</body>
</html>