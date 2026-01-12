# 📋 Task Pro v2.0 - Gestionnaire de Tâches Professionnel

## 🚀 Présentation

Task Pro est une application web moderne de gestion de tâches avec système de catégories, notifications en temps réel, et rapports détaillés.

### ✨ Fonctionnalités principales

- ✅ **Gestion complète des tâches** avec statuts et priorités
- 🗂️ **Système de catégories** personnalisables (icônes + couleurs)
- 👥 **Gestion des utilisateurs** (Admin / Employés)
- 🔔 **Notifications en temps réel** (BDD + Email)
- 📊 **Rapports et statistiques** détaillés
- 📧 **Emails HTML** automatiques (PHPMailer)
- 🎨 **Interface moderne** et responsive
- 🔐 **Sécurité renforcée**

---

## 📁 Structure des Dossiers

```
task-pro/
│
├── 📁 config/                    # Configuration
│   ├── DB_connection.php         # Connexion base de données
│   └── email_config.php          # Configuration emails
│
├── 📁 includes/                  # Composants réutilisables
│   ├── header.php                # En-tête
│   └── nav.php                   # Navigation
│
├── 📁 auth/                      # Authentification
│   ├── login.php                 # Connexion
│   └── logout.php                # Déconnexion
│
├── 📁 admin/                     # Espace administrateur
│   ├── index.php                 # Dashboard admin
│   ├── 📁 users/                 # Gestion utilisateurs
│   │   ├── index.php
│   │   ├── add.php
│   │   ├── edit.php
│   │   ├── delete.php
│   │   └── view.php
│   ├── 📁 tasks/                 # Gestion tâches admin
│   │   ├── create.php
│   │   ├── edit.php
│   │   └── delete.php
│   ├── 📁 categories/            # Gestion catégories
│   │   ├── index.php
│   │   ├── add.php
│   │   ├── edit.php
│   │   └── delete.php
│   └── reports.php               # Rapports
│
├── 📁 employee/                  # Espace employé
│   └── index.php                 # Dashboard employé
│
├── 📁 common/                    # Pages communes
│   ├── tasks.php                 # Liste des tâches
│   ├── view-task.php             # Détails tâche
│   ├── update-task-status.php    # Mise à jour statut
│   ├── notifications.php         # Notifications
│   └── profile.php               # Profil utilisateur
│
├── 📁 assets/                    # Ressources statiques
│   ├── 📁 css/
│   │   └── style.css
│   ├── 📁 js/
│   └── 📁 images/
│
├── 📁 cron/                      # Tâches planifiées
│   └── cron_notifications.php    # Notifications automatiques
│
├── 📁 vendor/                    # Dépendances Composer
│
├── index.php                     # Point d'entrée
├── .htaccess                     # Configuration Apache
├── DB.sql                        # Schéma base de données
└── README.md                     # Ce fichier
```

---

## 🔧 Installation

### Prérequis

- **PHP** 7.4 ou supérieur
- **MySQL** 5.7 ou supérieur
- **Apache** avec mod_rewrite activé
- **Composer** (pour PHPMailer)

### Étape 1 : Cloner/Télécharger le projet

```bash
git clone https://github.com/votre-repo/task-pro.git
cd task-pro
```

### Étape 2 : Installer les dépendances

```bash
composer install
```

Si Composer n'est pas installé : [Installer Composer](https://getcomposer.org/download/)

### Étape 3 : Créer la base de données

1. Ouvrir **phpMyAdmin**
2. Créer une nouvelle base de données : `todo_list_db`
3. Importer le fichier **DB.sql**

Ou en ligne de commande :

```bash
mysql -u root -p
CREATE DATABASE todo_list_db;
USE todo_list_db;
SOURCE DB.sql;
EXIT;
```

### Étape 4 : Configurer la connexion DB

Éditer **`config/DB_connection.php`** :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'todo_list_db');
define('DB_USER', 'root');          // Votre utilisateur MySQL
define('DB_PASS', '');              // Votre mot de passe MySQL
```

### Étape 5 : Configurer les emails

Éditer **`config/email_config.php`** :

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'votre-email@gmail.com');
define('SMTP_PASSWORD', 'votre-mot-de-passe-app');
define('APP_BASE_URL', 'http://localhost/task-pro');
```

**Pour Gmail :**
1. Activer la validation en 2 étapes
2. Générer un mot de passe d'application : [Guide Google](https://support.google.com/accounts/answer/185833)

### Étape 6 : Configurer Apache

Assurez-vous que **mod_rewrite** est activé :

```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### Étape 7 : Permissions (Linux/Mac)

```bash
chmod -R 755 task-pro/
chmod -R 777 task-pro/assets/
```

---

## 🎯 Utilisation

### Connexion par défaut

**Administrateur :**
- Username : `admin`
- Password : `admin123`

### Créer le premier utilisateur

1. Connectez-vous en tant qu'admin
2. Allez dans **Utilisateurs** > **Nouvel Utilisateur**
3. Remplissez le formulaire
4. Un email de bienvenue sera envoyé automatiquement

### Créer des catégories

1. Allez dans **Catégories** > **Nouvelle Catégorie**
2. Choisissez un nom, une couleur et une icône
3. Les catégories apparaîtront dans la création de tâches

### Créer une tâche

1. Cliquez sur **Nouvelle Tâche**
2. Remplissez le formulaire :
   - Titre
   - Description (optionnel)
   - Assigné à (employé)
   - Catégorie (optionnel)
   - Priorité
   - Date d'échéance (optionnel)
3. L'employé recevra un email automatique

---

## 📧 Configuration Email Avancée

### Utiliser Mailtrap (pour tests)

```php
define('SMTP_HOST', 'smtp.mailtrap.io');
define('SMTP_PORT', 2525);
define('SMTP_USERNAME', 'votre-username');
define('SMTP_PASSWORD', 'votre-password');
```

### Utiliser un serveur SMTP personnel

```php
define('SMTP_HOST', 'mail.votredomaine.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'contact@votredomaine.com');
define('SMTP_PASSWORD', 'votre-password');
```

---

## ⏰ Notifications Automatiques (Cron)

### Configuration du Cron Job

Le fichier `cron/cron_notifications.php` envoie des notifications automatiques pour :
- Tâches arrivant à échéance dans 30 minutes
- Tâches en retard

#### Sous Linux/Mac :

```bash
crontab -e
```

Ajouter :

```bash
*/5 * * * * php /chemin/vers/task-pro/cron/cron_notifications.php
```

#### Sous Windows (Planificateur de tâches) :

1. Ouvrir le Planificateur de tâches
2. Créer une tâche de base
3. Déclencheur : Répéter toutes les 5 minutes
4. Action : Démarrer un programme
5. Programme : `C:\xampp\php\php.exe`
6. Argument : `C:\xampp\htdocs\task-pro\cron\cron_notifications.php`

---

## 🔐 Sécurité

### Recommandations de production

1. **Changer les mots de passe par défaut**
2. **Activer HTTPS** (décommenter dans .htaccess)
3. **Désactiver display_errors** (dans .htaccess)
4. **Utiliser des mots de passe hashés** (bcrypt recommandé)
5. **Configurer un pare-feu** (fail2ban)
6. **Sauvegardes régulières** de la base de données

### Fichier .htaccess

Le fichier `.htaccess` inclut :
- Protection contre XSS
- Protection contre les injections SQL
- Blocage des fichiers sensibles
- Headers de sécurité
- Protection contre le hotlinking

---

## 🎨 Personnalisation

### Changer les couleurs

Éditer **`assets/css/style.css`** :

```css
:root {
    --primary: #667eea;        /* Couleur principale */
    --primary-dark: #764ba2;   /* Couleur secondaire */
    /* ... */
}
```

### Ajouter une nouvelle icône de catégorie

Éditer **`admin/categories/add.php`** :

```php
$available_icons = [
    'bi-votre-icone' => 'Votre Label',
    // ...
];
```

Liste complète : [Bootstrap Icons](https://icons.getbootstrap.com/)

---

## 🐛 Dépannage

### Erreur de connexion DB

**Solution :**
1. Vérifier les identifiants dans `config/DB_connection.php`
2. Vérifier que MySQL est démarré
3. Vérifier que la base de données existe

### Emails non envoyés

**Solution :**
1. Vérifier les identifiants SMTP dans `config/email_config.php`
2. Tester avec Mailtrap d'abord
3. Vérifier les logs d'erreurs PHP

### Erreur 500

**Solution :**
1. Activer l'affichage des erreurs dans `.htaccess`
2. Vérifier les logs Apache : `/var/log/apache2/error.log`
3. Vérifier les permissions des fichiers

### CSS/JS ne se chargent pas

**Solution :**
1. Vérifier les chemins relatifs
2. Vider le cache du navigateur (Ctrl+F5)
3. Vérifier la console du navigateur (F12)

---

## 📊 Base de Données

### Tables principales

- **users** : Utilisateurs (admin/employés)
- **tasks** : Tâches avec assignation
- **categories** : Catégories de tâches
- **notifications** : Notifications utilisateurs

### Schéma complet

Voir **DB.sql** pour le schéma détaillé avec relations.

---

## 🤝 Contribution

Les contributions sont les bienvenues !

1. Fork le projet
2. Créer une branche : `git checkout -b feature/ma-feature`
3. Commit : `git commit -m 'Ajout de ma feature'`
4. Push : `git push origin feature/ma-feature`
5. Ouvrir une Pull Request

---

## 📝 Licence

Ce projet est sous licence MIT. Voir le fichier `LICENSE` pour plus de détails.

---

## 👨‍💻 Auteur

**Votre Nom**
- Email : votre-email@example.com
- GitHub : [@votre-username](https://github.com/votre-username)

---

## 📞 Support

Pour toute question ou problème :
- Ouvrir une **Issue** sur GitHub
- Envoyer un email à : support@taskpro.com
- Consulter la **documentation en ligne**

---

## 🎉 Remerciements

- Bootstrap 5 pour l'UI
- Bootstrap Icons pour les icônes
- PHPMailer pour l'envoi d'emails
- Chart.js pour les graphiques

---

## 📅 Changelog

### Version 2.0 (Janvier 2026)
- ✅ Ajout du système de catégories
- ✅ Réorganisation complète de la structure
- ✅ Interface modernisée
- ✅ Notifications en temps réel
- ✅ Emails HTML professionnels
- ✅ Rapports et statistiques avancés

### Version 1.0 (Initial)
- ✅ Gestion basique des tâches
- ✅ Système d'authentification
- ✅ Rôles admin/employé

---

**🚀 Bon développement avec Task Pro !**