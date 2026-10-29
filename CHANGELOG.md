# Pexalvo Side Cart

## 1.15.32 — 2026-10-28

- Défilement unique du panier lorsque les notifications AJAX réduisent la hauteur disponible : liste d'articles indépendante si les sections fixes tiennent, défilement global en faible hauteur.
- Dimensionnement interne isolé du thème et positions de défilement conservées pendant les changements de mode et les réponses AJAX.
- Notifications, quantités, coupons, recommandations, accessibilité et réglages existants conservés.

## 1.15.31 — 2026-10-28

- Catalogues français France et Canada actualisés pour les packs de langue WordPress.org, avec sources de traduction et fichiers compilés conservés séparément du ZIP installable.
- Chargement automatique WordPress, réglages personnalisés et comportement du panier conservés.

## 1.15.30 — 2026-10-28

- Attente des boutons +/− réduite à 75 ms ; saisie manuelle regroupée à 250 ms et file de quantités conservée.
- Fragments natifs WooCommerce et filtres tiers intégrés à la réponse existante lorsque leur moteur est actif, avec cache et synchronisation des mini-paniers conservés.
- Notifications Blocks d'une mutation contrôlée regroupées avec sa lecture du tiroir ; changements externes ultérieurs et reprise après erreur conservés.

## 1.15.29 — 2026-10-28

- Défilement de repli pour garder le paiement accessible lorsque les sections du tiroir dépassent la hauteur disponible.
- Contrôles du tiroir fermé retirés du parcours clavier, animation et restauration du focus conservées.
- Couleurs globales Divi résolues dans le Visual Builder et aperçu réactif à leurs modifications.
- Valeurs téléphone vides héritées de la tablette avant l'ordinateur pour les dimensions, couleurs, icônes et positions.
- Readme de l'archive synchronisé avec la source ; vérification du contenu des fichiers ajoutée au contrôle de livraison.

## 1.15.28 — 2026-09-24

- URL d'auteur remplacée par https://www.pexalvo.com/ dans les sources et catalogues locaux.
- Nom d'auteur pixelmedias.ca conservé.

## 1.15.27 — 2026-09-24

- Ajouts rapprochés toujours synchronisés ; seul l'auto-affichage conserve son délai anti-doublon.
- Coupon en cours de saisie, focus clavier et sélection préservés pendant les rafraîchissements.
- Le code appliqué avec succès est effacé uniquement si aucun nouveau brouillon ne le remplace.

## 1.15.26 — 2026-09-24

- Scripts PowerShell et catalogues de traduction conservés localement, exclus du ZIP WordPress.org.
- Chargement des traductions confié à WordPress sans appel manuel à load_plugin_textdomain().
- Reconstruction du JavaScript lisible documentée directement dans le readme distribué.
- Corrections du panier de la version 1.15.25 conservées.

## 1.15.25 — 2026-09-24

- Rafraîchissement repris après un ajout externe reçu pendant une requête panier.
- État courant chargé au démarrage public et à l'ouverture du tiroir, y compris sur une page en cache.
- Nonce expiré renouvelé via les fragments WooCommerce ; seule une lecture est retentée, jamais une mutation.

## 1.15.24 — 2026-09-08

- Prix WooCommerce conservé dans le module et le menu lors de l'ajout d'un module Divi.
- État du panier disponible même avant l'insertion du premier lanceur ou sans bouton flottant.
- Messages incomplets du Builder ignorés pour préserver les derniers prix et compteurs valides.

## 1.15.23 — 2026-09-08

- Icône du panier du menu maintenue à 26 px, même lorsque le montant s'allonge.
- Largeur minimale du bouton adaptée à son contenu pour éviter les chevauchements.
- Compteur du menu réduit à 18 px et espacement avec le prix ajusté.

## 1.15.22 — 2026-09-08

- Traductions transmises par le chargeur Divi et libellés actualisés lors de l'enregistrement du module.
- Langue des contrôles choisie selon le profil administrateur.
- Aperçu des icônes synchronisé avec le breakpoint Divi, même lorsque le canevas et la fenêtre principale ont des largeurs différentes.
- Annulation : restauration des trois icônes flottantes et de leurs valeurs héritées.
- Positions tablette et téléphone préservées indépendamment de la position ordinateur.
- Valeurs propres à chaque ligne de l'éditeur responsive natif Divi ; onglet conservé au changement de vue.
- Fenêtre de réglages positionnée pour garder l'éditeur responsive visible.
- Ouverture du module présent via l'API native Divi, sans simulation de clic ni attente de sa barre d'outils.
- Aperçu des couleurs normal/survol synchronisé pour le bouton flottant et le menu du canevas.
- Quantités absentes, non numériques ou infinies refusées sans suppression de l'article.
- Une quantité non nulle convertie en zéro est refusée ; seule une demande explicite de quantité zéro supprime l'article.
- Valeurs de réglages imbriquées mal formées ignorées en conservant les réglages existants.

## 1.15.21 — 2026-09-08

- Auteur : pixelmedias.ca ; URL d'auteur : https://www.pexalvo.com/.
- Identité Pexalvo, logo original et code court [pexalvosidecart] conservés.

## 1.15.20 — 2026-09-08

- Identifiants, classes, fichiers, espace de noms Divi et métadonnées intégralement Pexalvo.
- Aucune migration ou compatibilité avec les noms précédents.
- Code court unique : [pexalvosidecart].
- Logo original conservé sur demande explicite.
