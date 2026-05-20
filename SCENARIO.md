# Scenario de test EventHub Pro

| Etape | Action | Resultat attendu |
|---|---|---|
| 1 | Organisateur cree "DevFest Marrakech 2026" avec capacite 5 | Evenement insere en base. L'email organisateur doit etre verifie apres configuration SMTP. |
| 2 | 4 utilisateurs s'inscrivent un par un | 4 inscriptions en base, compteur live mis a jour, emails de confirmation vers `nadaflilis603@gmail.com` si SMTP configure. |
| 3 | Le 4e inscrit declenche le seuil 80% | `events.alert_sent` passe a 1 apres envoi reussi, alerte avec rapport PDF jointe si SMTP/TCPDF sont configures. |
| 4 | Le 5e utilisateur s'inscrit | Capacite 5/5, bouton desactive, badge Complet visible. |
| 5 | Organisateur telecharge le rapport | PDF 3 pages: resume, inscrits, graphique en barres. A verifier visuellement et ajuster si besoin. |
| 6 | Inscrit utilise le lien de desinscription | Le token supprime l'inscription, une place est liberee, token invalide affiche une erreur propre. |

## A completer par toi apres test reel

- Date/heure du test:20/05/2026, de 11h a 14h
- SMTP utilise:- SMTP utilise: Gmail SMTP (`smtp.gmail.com`, port 587, TLS), compte `nadaflilis603@gmail.com`, App Password configure.
- Captures prises: ![envoi mail](image-8.png)/ ![pdf ticket](image-9.png) / ![saturation de place](image-10.png) /![email dalert](image-11.png) / ![dashboard](image-15.png)
- Resultat exact des emails:Email de confirmation reçu sur nadaflilis603@gmail.com. Test SMTP OK
- Resultat exact du PDF page 3: Graphique visible, rapport lisible, 3 pages OK : ![rapport page 1](image-12.png) /![rapport page 2](image-13.png) / ![rapport page 3](image-14.png)
- Token de test valide/invalide essaye:token 111111... testé, désinscription réussie puis token invalide au deuxième essai ![lien inactive](image-6.png) /![desinscription](image.png)

