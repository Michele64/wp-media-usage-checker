=== Media Usage Checker ===
Contributors: michelechesi
Tags: médias, médias inutilisés, nettoyage, médiathèque, quarantaine
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.11.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Liste les médias non rattachés, montre où ils sont encore utilisés et déplace éventuellement les fichiers inutilisés en quarantaine.

== Description ==

Liste tous les médias non rattachés à un article et montre où chaque fichier est encore utilisé (contenu, métadonnées, options, Enfold, etc.). L'analyse est en lecture seule ; les fichiers ne sont modifiés qu'après un clic explicite.

* Quarantaine : déplacez les candidats dans un dossier protégé, restaurez-les ou supprimez-les définitivement.
* Date d'accès et nettoyage automatique facultatif des médias inutilisés et non consultés depuis X mois (ne supprime jamais automatiquement).
* Analyse du journal d'accès dans le navigateur : indique si les médias sont encore demandés (aucune adresse IP ni user-agent n'est enregistré).
* Les doublons et les entrées sans fichier sont reconnus et protégés.

« Aucune occurrence » est une indication, pas une preuve. Faites toujours une sauvegarde avant de supprimer.

== Installation ==

1. Téléversez le ZIP via Extensions → Ajouter → Téléverser une extension et activez-la.
2. Ouvrez Médias → Vérificateur d'utilisation des médias et lancez l'analyse.
3. En cas de passage depuis l'ancien dossier medien-verwendungspruefer, désactivez et supprimez d'abord cette version ; les réglages et la quarantaine sont conservés.

== Changelog ==

= 1.11.0 =
* Nouveau bouton « Télécharger, puis supprimer définitivement » dans la vue quarantaine : regroupe les médias sélectionnés (originaux, tailles et sauvegardes) dans un fichier ZIP, lance le téléchargement et demande une dernière confirmation avant la suppression.

= 1.10.1 =
* Avant la suppression définitive de médias, un avertissement rappelle de créer une sauvegarde d’uploads si UpdraftPlus est installé.

= 1.10.0 =
* Si UpdraftPlus est actif, un nouveau bouton lance la sauvegarde du seul dossier uploads (recommandé avant de supprimer définitivement des médias). Elle s’exécute en arrière-plan via WP-Cron avec vos réglages de stockage UpdraftPlus ; un lien ouvre la page UpdraftPlus.

= 1.9.0 =
* Analyse du frontend optionnelle : récupère tous les types de contenu publics, les archives de termes/auteurs/dates et les feuilles de style trouvées (y compris @import) et recherche les médias dans le rendu. Trouve les médias utilisés uniquement par le thème ou les extensions. Le nettoyage automatique répète l’analyse du frontend si la dernière analyse manuelle l’a utilisée.

= 1.8.2 =
* Ajout de traductions : espagnol, portugais (Brésil), néerlandais, polonais, japonais et chinois (simplifié).

= 1.8.1 =
* Ajout d'un lien « Réglages » dans la liste des extensions, qui ouvre la page de l'extension.

= 1.8.0 =
* Mises à jour automatiques via les releases GitHub (Plugin Update Checker 6.x) avec fenêtre « Voir les détails » localisée ; l'anglais est désormais la langue source (allemand, danois, italien et français en traductions) ; nom affiché « Media Usage Checker » ; slug, dossier et domaine de texte renommés en wp-media-usage-checker.

= 1.7.0 =
* Les candidats non déplaçables (doublons d'entrées utilisées, fichiers manquants) sont reconnus et signalés ; nouvelles actions pour ne supprimer que l'entrée ; l'exécution automatique les ignore.

= 1.6.1 =
* Les tuiles du récapitulatif tiennent sur une seule ligne sur les grands écrans.

= 1.6.0 =
* La tuile « Candidats » ne compte en direct que les médias inutilisés hors quarantaine ; nouvelle tuile « Taille de la quarantaine ».

= 1.5.0 =
* Fusion avec « Medien-Aufräumer » : date d'accès, colonne et filtre « Dernier accès », encadré de réglages et exécution automatique facultative via WP-Cron (déplace uniquement en quarantaine, ne supprime jamais).

= 1.4.0 =
* Option pour exclure le dossier de quarantaine des sauvegardes UpdraftPlus.

= 1.3.2 =
* Correctif : avec de grandes sélections contenant des doublons, « Pas un candidat » n'est plus signalé pour des médias déjà déplacés via leur groupe de doublons.

= 1.3.1 =
* Correctif : « Tout sélectionner » sélectionne tous les résultats du filtre actuel ; les actions groupées s'exécutent par lots de 25.

= 1.3.0 =
* Analyse du journal d'accès (dans le navigateur), colonne et filtre « Requêtes », avertissement supplémentaire avant la quarantaine, colonnes CSV.

= 1.2.2 =
* Correctif : les doublons sont traités en groupe lors du déplacement ; un fichier encore utilisé par une autre entrée n'est plus déplacé.

= 1.2.1 =
* Correctif : message plus clair avec le chemin attendu ; les fichiers manquants sont signalés « Fichier manquant ».

= 1.2.0 =
* En-têtes de tableau triables (côté serveur sur tous les résultats), utilisables au clavier.

= 1.1.0 =
* Quarantaine avec restauration et suppression définitive, filtre « En quarantaine », actions groupées, contrôles de sécurité.

= 1.0.0 =
* Première version : analyse, filtres, recherche, pagination, export CSV, lecture seule.

