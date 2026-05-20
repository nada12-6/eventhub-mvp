# Choix techniques

## TCPDF vs Dompdf

TCPDF est choisi car le sujet impose un graphique en barres en PHP pur. Ses primitives `Rect()`, `Line()` et `SetFillColor()` permettent de dessiner directement les barres, axes, grilles, bandeaux et separations sans image externe ni JavaScript. Dompdf est meilleur pour convertir du HTML/CSS, mais moins adapte a ce dessin procedural precis.

## Anti-doublon email 80%

La colonne `events.alert_sent` est utilisee car elle est simple, persistante et atomique avec la base de donnees. Un fichier lock serait fragile entre environnements, et une table `mail_logs` repond mieux a l'audit qu'a la question binaire "alerte deja envoyee pour cet evenement ?".

## Filtres dynamiques PDO

La recherche utilise deux tableaux: `$conditions[]` pour les fragments SQL fixes et `$bindings[]` pour les valeurs. Cela permet de combiner librement `keyword`, `category`, `date_from`, `date_to` et `has_places` sans concatener de valeurs utilisateur dans le SQL. Le code reste lisible et les requetes restent preparees.

## Architecture MVC

Les Models contiennent uniquement les requetes PDO. Les Controllers coordonnent la logique metier: validation, inscription, alerte 80%, choix de reponse JSON ou vue. Les Views affichent l'interface et gardent seulement du PHP minimal de rendu. Les endpoints historiques (`api/events.php`, `events/register.php`) sont conserves pour respecter le sujet, tandis que `public/index.php` sert de front controller MVC bonus.

