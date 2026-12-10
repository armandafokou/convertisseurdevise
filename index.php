<?php
declare(strict_types=1);

/**
 * Convertisseur de devises : toutes les devises proposées par l'API.
 * Taux fournis par ExchangeRate-API (open.er-api.com), mis à jour une fois par jour.
 */

const API_URL     = 'https://open.er-api.com/v6/latest/USD';
const CACHE_FICHIER = __DIR__ . '/cache/taux.json';
const CACHE_DUREE = 6 * 3600; // 6 heures : l'API ne change ses taux qu'une fois par jour

// Noms des devises les plus courantes. Les autres s'affichent avec leur code seul.
const NOMS = [
    'EUR' => 'Euro', 'USD' => 'Dollar américain', 'GBP' => 'Livre sterling',
    'CHF' => 'Franc suisse', 'CAD' => 'Dollar canadien', 'AUD' => 'Dollar australien',
    'JPY' => 'Yen japonais', 'CNY' => 'Yuan chinois', 'INR' => 'Roupie indienne',
    'XAF' => 'Franc CFA (CEMAC)', 'XOF' => 'Franc CFA (UEMOA)', 'MAD' => 'Dirham marocain',
    'DZD' => 'Dinar algérien', 'TND' => 'Dinar tunisien', 'EGP' => 'Livre égyptienne',
    'NGN' => 'Naira nigérian', 'GHS' => 'Cedi ghanéen', 'ZAR' => 'Rand sud-africain',
    'KES' => 'Shilling kényan', 'CDF' => 'Franc congolais', 'RWF' => 'Franc rwandais',
    'BRL' => 'Réal brésilien', 'MXN' => 'Peso mexicain', 'ARS' => 'Peso argentin',
    'RUB' => 'Rouble russe', 'TRY' => 'Livre turque', 'PLN' => 'Zloty polonais',
    'SEK' => 'Couronne suédoise', 'NOK' => 'Couronne norvégienne', 'DKK' => 'Couronne danoise',
    'CZK' => 'Couronne tchèque', 'HUF' => 'Forint hongrois', 'RON' => 'Leu roumain',
    'AED' => 'Dirham des Émirats', 'SAR' => 'Riyal saoudien', 'ILS' => 'Shekel israélien',
    'KRW' => 'Won sud-coréen', 'SGD' => 'Dollar de Singapour', 'HKD' => 'Dollar de Hong Kong',
    'THB' => 'Baht thaïlandais', 'IDR' => 'Roupie indonésienne', 'VND' => 'Dong vietnamien',
    'NZD' => 'Dollar néo-zélandais', 'UAH' => 'Hryvnia ukrainienne',
];

/** Retourne les taux (tableau) ou null si rien n'est disponible. */
function chargerTaux(): ?array
{
    // 1. Cache encore frais ?
    if (is_file(CACHE_FICHIER) && time() - filemtime(CACHE_FICHIER) < CACHE_DUREE) {
        $donnees = json_decode((string) file_get_contents(CACHE_FICHIER), true);
        if (is_array($donnees) && isset($donnees['rates'])) {
            return $donnees;
        }
    }

    // 2. Appel à l'API
    $contexte = stream_context_create(['http' => [
        'timeout' => 8,
        'header'  => "User-Agent: convertisseur-portfolio\r\n",
    ]]);
    $brut = @file_get_contents(API_URL, false, $contexte);
    $donnees = $brut !== false ? json_decode($brut, true) : null;

    if (is_array($donnees) && ($donnees['result'] ?? '') === 'success' && isset($donnees['rates'])) {
        if (!is_dir(dirname(CACHE_FICHIER))) {
            @mkdir(dirname(CACHE_FICHIER), 0775, true);
        }
        @file_put_contents(CACHE_FICHIER, json_encode($donnees));
        return $donnees;
    }

    // 3. Secours : ancien cache, même périmé
    if (is_file(CACHE_FICHIER)) {
        $donnees = json_decode((string) file_get_contents(CACHE_FICHIER), true);
        if (is_array($donnees) && isset($donnees['rates'])) {
            return $donnees;
        }
    }
    return null;
}

function formater(float $nombre): string
{
    $decimales = abs($nombre) >= 1 ? 2 : 6;
    return number_format($nombre, $decimales, ',', ' ');
}

$donnees = chargerTaux();
$taux    = $donnees['rates'] ?? [];
ksort($taux);

// Lecture sécurisée du formulaire (méthode GET : le résultat peut être partagé par lien)
$montantBrut = str_replace([' ', ','], ['', '.'], (string) ($_GET['montant'] ?? '100'));
$de          = strtoupper((string) ($_GET['de'] ?? 'EUR'));
$vers        = strtoupper((string) ($_GET['vers'] ?? 'XAF'));

$erreur   = null;
$resultat = null;
$tauxPaire = null;

if ($donnees === null) {
    $erreur = "Les taux de change sont indisponibles pour le moment. Réessayez dans quelques minutes.";
} elseif (!is_numeric($montantBrut) || (float) $montantBrut < 0) {
    $erreur = "Entrez un montant valide, par exemple 100 ou 12,50.";
} elseif (!isset($taux[$de]) || !isset($taux[$vers])) {
    $erreur = "Choisissez deux devises dans les listes.";
} else {
    $montant   = (float) $montantBrut;
    $tauxPaire = $taux[$vers] / $taux[$de];
    $resultat  = $montant * $tauxPaire;
}

$misAJour = isset($donnees['time_last_update_unix'])
    ? date('d/m/Y', (int) $donnees['time_last_update_unix'])
    : null;

function e(string $texte): string
{
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}

function options(array $taux, string $choisie): string
{
    $html = '';
    foreach (array_keys($taux) as $code) {
        $nom   = NOMS[$code] ?? '';
        $texte = $nom !== '' ? "$code, $nom" : $code;
        $sel   = $code === $choisie ? ' selected' : '';
        $html .= '<option value="' . e($code) . '"' . $sel . '>' . e($texte) . '</option>';
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Convertisseur de devises</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Work+Sans:wght@400;500;600&display=swap">
    <style>
        :root{--vf:#17363d;--vm:#24505a;--ocre:#d9a441;--encre:#1d2a2e;--gris:#56656a;--clair:#eef3f3;--bord:#d5dedf}
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:"Work Sans","Segoe UI",Arial,sans-serif;line-height:1.6;color:var(--encre);background:var(--clair);padding:32px 16px}
        .carte{max-width:560px;margin:0 auto;background:#fff;border-top:5px solid var(--ocre);border-radius:6px;padding:32px;box-shadow:0 2px 14px rgba(23,54,61,.15)}
        h1{font-family:Fraunces,Georgia,serif;color:var(--vf);font-size:1.9rem;line-height:1.15;margin-bottom:6px}
        .intro{color:var(--gris);margin-bottom:24px}
        label{display:block;font-weight:600;margin:16px 0 6px}
        input,select{width:100%;font:inherit;padding:10px 12px;border:2px solid var(--bord);border-radius:6px;background:#fff;color:var(--encre)}
        input:focus,select:focus,button:focus-visible,a:focus-visible{outline:3px solid var(--ocre);outline-offset:2px}
        .ligne{display:grid;grid-template-columns:1fr auto 1fr;gap:10px;align-items:end}
        .echange{font:600 1.2rem inherit;font-family:inherit;padding:10px 14px;border:2px solid var(--bord);border-radius:6px;background:var(--clair);color:var(--vf);cursor:pointer}
        .echange:hover{border-color:var(--ocre)}
        .valider{width:100%;margin-top:24px;font:600 1rem inherit;font-family:inherit;padding:12px;border:2px solid var(--ocre);border-radius:6px;background:var(--ocre);color:var(--vf);cursor:pointer}
        .valider:hover{background:#e6b657}
        .resultat{margin-top:28px;padding:20px;background:var(--vf);color:#eaf1f0;border-radius:6px}
        .resultat .grand{font-family:Fraunces,Georgia,serif;font-size:1.9rem;color:#fff;overflow-wrap:anywhere}
        .resultat .petit{font-size:.92rem;margin-top:6px}
        .erreur{margin-top:24px;padding:14px 16px;border-left:4px solid #b3412f;background:#fbeceA;color:#6e2417;border-radius:4px}
        .pied{margin-top:24px;font-size:.85rem;color:var(--gris)}
        @media(max-width:520px){.ligne{grid-template-columns:1fr}.echange{justify-self:center}.carte{padding:22px}}
    </style>
</head>
<body>
<main class="carte">
    <h1>Convertisseur de devises</h1>
    <p class="intro">Convertissez un montant entre <?= count($taux) ?: 'toutes les' ?> devises du monde.</p>

    <form method="get" action="">
        <label for="montant">Montant</label>
        <input id="montant" name="montant" type="text" inputmode="decimal"
               value="<?= e((string) ($_GET['montant'] ?? '100')) ?>" required>

        <div class="ligne">
            <div>
                <label for="de">De</label>
                <select id="de" name="de"><?= options($taux, $de) ?></select>
            </div>
            <button class="echange" type="button" id="echange" aria-label="Échanger les deux devises">⇄</button>
            <div>
                <label for="vers">Vers</label>
                <select id="vers" name="vers"><?= options($taux, $vers) ?></select>
            </div>
        </div>

        <button class="valider" type="submit">Convertir</button>
    </form>

    <?php if ($erreur !== null): ?>
        <p class="erreur" role="alert"><?= e($erreur) ?></p>
    <?php elseif ($resultat !== null): ?>
        <section class="resultat" aria-live="polite">
            <p class="grand"><?= e(formater((float) $montantBrut)) ?> <?= e($de) ?> = <?= e(formater($resultat)) ?> <?= e($vers) ?></p>
            <p class="petit">1 <?= e($de) ?> = <?= e(formater($tauxPaire)) ?> <?= e($vers) ?></p>
        </section>
    <?php endif; ?>

    <p class="pied">
        Taux du <?= $misAJour ? e($misAJour) : 'jour' ?>, mis à jour une fois par jour.
        Ils sont indicatifs et ne remplacent pas le taux d'une banque.
        Données :
        <a href="https://www.exchangerate-api.com" target="_blank" rel="noopener">ExchangeRate-API</a>.
    </p>
</main>

<script>
    // Bouton ⇄ : échange les deux devises
    document.getElementById('echange').addEventListener('click', function () {
        var de = document.getElementById('de');
        var vers = document.getElementById('vers');
        var temp = de.value;
        de.value = vers.value;
        vers.value = temp;
    });
</script>
</body>
</html>
