# Convertisseur de devises (PHP)

Petit convertisseur entre toutes les devises proposées par l'API (environ 160),
dont l'euro, le dollar et le franc CFA.

## Ce que le projet montre
- Formulaire PHP en méthode GET (le résultat se partage par lien)
- Validation et échappement des données (`htmlspecialchars`)
- Appel à une API externe sans clé (`file_get_contents`)
- Cache dans un fichier JSON, avec secours si l'API est indisponible

## Lancer le projet
```
php -S localhost:8000
```
Puis ouvrir http://localhost:8000

Prérequis : PHP 8 avec `allow_url_fopen` et l'extension `openssl` activées
(c'est le cas par défaut dans XAMPP).

## Données
Taux fournis par [ExchangeRate-API](https://www.exchangerate-api.com),
mis à jour une fois par jour. Ils sont indicatifs.
