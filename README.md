# Dictionnaire de citations

Site participatif en PHP et MySQL réalisé par **Bastien CRAVELLO** et **Iyan GOFFENEY**.

- **Site en ligne (Alwaysdata) :** https://iyan.alwaysdata.net
- **Dépôt GitHub :** https://github.com/Asbetube/Mini-Projet-CRAVELLO-b-et-GOFFENEY

## Fichiers

- `index.php` regroupe la logique PHP et toutes les sections de la page.
- `config.php` contient les paramètres de connexion aux bases locale et Alwaysdata.
- `schema.sql` crée les tables MySQL des comptes et des citations.
- `style.css` définit la mise en page et les couleurs du site.
- `app.js` fait défiler les citations et change l'image indépendamment.

## Démarrage avec WAMP

1. Copier ces fichiers dans `C:\wamp64\www`.
2. Démarrer les services WAMP.
3. Vérifier la connexion locale dans `config.php`.
4. Ouvrir `http://localhost/`.

La base `dictionnaire_citations` doit déjà exister et contenir les tables créées par `schema.sql`.

## Alwaysdata

Configurer l'hôte, le nom de la base, l'utilisateur et le mot de passe dans `config.php`. Définir ensuite `QUOTE_DB_TARGET=alwaysdata` dans l'environnement PHP pour utiliser cette base.

## Comptes

Les comptes sont enregistrés dans la table `users`. Leurs mots de passe doivent être hachés avec `password_hash()`. Les visiteurs non connectés peuvent consulter les citations. Un compte connecté peut en déposer ; le rôle `admin` peut aussi les supprimer.
