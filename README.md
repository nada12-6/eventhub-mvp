# EventHub Pro MVC

## Installation XAMPP

1. Copier le dossier `eventhub_mvp_solution` dans `C:\xampp\htdocs\eventhub_mvp`.
2. Demarrer Apache et MySQL.
3. Importer `database/schema.sql` dans phpMyAdmin.
4. Ouvrir:

```text
http://localhost/eventhub_mvp/public/
```

Dashboard:

```text
http://localhost/eventhub_mvp/public/dashboard
```

## Ce que tu dois faire toi-meme

- Renseigner les vrais identifiants SMTP dans `config/mailer.php`.
- Verifier que les emails arrivent a `nadaflilis603@gmail.com`.
- Ajouter les bibliotheques fournies si elles manquent: `lib/PHPMailer`, `lib/tcpdf`, `lib/phpqrcode`.
- Generer un rapport PDF et verifier visuellement la page 3.
- Completer `SCENARIO.md` avec tes vrais resultats.
- Prendre deux captures du dashboard.
- Lire les commentaires dans `events/create.php`, `api/events.php`, `mail/AlertMailer.php`.

