# Pexalvo Side Cart

## 1.16.20 — 2026-11-20

- Réduction des croix de suppression sur les lignes produit, avec une zone cliquable identique.

## 1.16.19 — 2026-11-20

- Le prix d'origine est barré dans les ventes croisées en promotion. Le prix remisé se lit sans soulignement.
- Le format des montants et les libellés pour lecteurs d'écran proviennent de WooCommerce.

## 1.16.18 — 2026-11-19

- Espacements verticaux ajustés sur ordinateur d'après le modèle corrigé. L'en-tête, les lignes produit et le pied du panier sont plus compacts.
- La liste des produits occupe l'espace disponible avant les ventes croisées.
- Marges latérales, tailles de police et hauteur du code promo conservées.

## 1.16.17 — 2026-11-19

- Marges latérales et écarts entre les images et les textes rapprochés du modèle.
- Champ et bouton du code promo ramenés à 42 px CSS sur ordinateur et tablette.
- Typographie de la 1.16.16 conservée.

## 1.16.16 — 2026-11-19

- Calibrage des tailles de texte du tiroir à partir des mêmes libellés dans les deux captures fournies.
- Rétablissement des tailles mobiles antérieures et de la taille configurée des notifications de code promo.

## 1.16.15 — 2026-11-19

- Taille de tous les textes du tiroir divisée par deux par rapport à la 1.16.14, sur ordinateur, tablette et téléphone, y compris les valeurs héritées et les messages de code promo personnalisés.
- Familles, graisses, espacements et dimensions déclarées des images et contrôles conservés.

## 1.16.14 — 2026-11-19

- Annulation des redimensionnements introduits en 1.16.13 : retour aux images, contrôles, hauteurs imposées et espacements verticaux de la 1.16.12.
- Marges latérales et écarts horizontaux ajustés sur ordinateur ; règles du téléphone conservées.
- Tailles de police étudiées élément par élément d'après la référence, à la demande de l'utilisateur ; familles et graisses existantes conservées.
- Code promo permanent, animations, paramètres partagés et calculs WooCommerce conservés.

## 1.16.13 — 2026-11-19

- Présentation rapprochée du modèle fourni : miniatures et typographie plus grandes sur ordinateur, contrôles de quantité plus lisibles et ventes croisées plus aérées.
- Pied du panier harmonisé : livraison, code promo permanent et totaux alignés ; bouton de paiement plus présent.
- Espacements horizontaux du modèle conservés : marges communes de 28 px sur ordinateur, écarts image/texte ajustés et points du carrousel espacés de 30 px.
- Largeur configurée, réglages partagés, adaptation mobile et calculs WooCommerce conservés.

## 1.16.12 — 2026-11-19

- Zone code promo toujours visible : libellé visuel, repliement, chevron et animation d'ouverture/fermeture retirés.
- Champ et bouton séparés de 10 px, arrondis indépendants et fonds clairs selon la capture fournie.
- Emplacement avant les totaux, opérations AJAX et textes personnalisés conservés.

## 1.16.11 — 2026-11-16

- Zone code promo déplacée sous les ventes croisées, après le choix de livraison et juste au-dessus des totaux.
- Libellé centré dans un cadre reprenant le choix de livraison : largeur, hauteur minimale, bordure, arrondi, fond et typographie.
- Glissement de 300 ms, conservation AJAX de la saisie et position des totaux et du paiement préservés.

## 1.16.10 — 2026-11-16

- Titre du code promo aligné à gauche et chevron à droite, avec ouverture et fermeture en glissement de 300 ms.
- Totaux et accès au paiement maintenus en place, y compris lorsque la zone de contenu doit défiler sur un écran court.
- Dernier choix conservé lors de clics rapides et après une actualisation AJAX ; réduction des animations respectée.

## 1.16.9 — 2026-11-16

- Zone code promo repliée par défaut, ouvrable depuis son libellé avec indicateur visuel et commande clavier.
- Codes appliqués toujours visibles ; état ouvert/fermé et saisie préservés pendant les mises à jour AJAX.
- Focus du coupon restauré vers le champ visible ou la commande de dépliage.

## 1.16.8 — 2026-11-16

- Retrait du bouton pause du carrousel, y compris lorsqu'un ancien fragment de panier est encore en cache.
- Le mode automatique utilise systématiquement le glissement. Le réglage de Style s'applique au mode manuel et conserve sa clé technique.
- Transition portée à 420 ms. Pause au survol et pendant la navigation au clavier, puis reprise automatique ; les clics sur les points ne bloquent plus définitivement la rotation.
- Préférence de réduction des animations conservée.

## 1.16.7 — 2026-11-16

- Points du carrousel rapprochés et espace supérieur du titre des ventes croisées augmenté, selon la capture validée.
- Animation de glissement facultative dans Style > Ventes croisées et défilement automatique facultatif dans Contenu, partagés entre WooCommerce et Divi.
- Rotation toutes les cinq secondes uniquement dans le panier ouvert, suspendue au survol, au focus, pendant les mises à jour et sur une page masquée. Commande de pause/reprise et respect de la réduction des animations.
- Navigation manuelle conservée ; animation et rotation désactivées par défaut.

## 1.16.6 — 2026-11-16

- Terminologie « ventes croisées » harmonisée dans les réglages WooCommerce et Divi, les aides et les libellés des textes associés.
- Option renommée « Afficher la progression vers la livraison gratuite » dans les deux éditeurs.
- Catalogues français France/Canada et anglais actualisés dans le ZIP unique. Identifiants des options et textes personnalisés conservés.
- Après copie des catalogues, retrait des anciennes traductions en mémoire pour afficher les nouveaux libellés dès la première page de mise à jour.

## 1.16.5 — 2026-11-15

- Onglet Contenu de WooCommerce : tous les réglages se suivent dans une seule liste, sans sous-rubriques ni accordéons. Ordre des champs et enregistrement conservés.

## 1.16.4 — 2026-11-15

- Livraison du plugin et des traductions dans un seul ZIP installable. Installation des catalogues dans `WP_LANG_DIR . '/plugins/'` à l'activation et au premier passage administrateur après une mise à jour.
- Chargement natif WordPress depuis ce dossier global ; les ressources embarquées ne sont pas un chemin de chargement. Aucun téléchargement externe ni modification des catalogues des autres plugins.

## 1.16.3 — 2026-11-15

- Catalogues complets livrés séparément dans l’arborescence `wp-content/languages/plugins/`, aux formats PO, MO et PHP pour le français France, le français Canada et l’anglais source.
- Retrait du chemin de langue interne et du chargement de secours : WordPress sélectionne nativement les catalogues du dossier standard.
- Affichage français du champ de police hérité, tout en préservant la valeur technique `Default`, les métadonnées Divi et les textes personnalisés.
- Mise à jour des scripts de construction et vérification des deux archives distinctes.

## 1.16.2 — 2026-11-15

- Actualisation des réglages et styles partagés au retour dans WooCommerce ou Divi, et à la réouverture du panneau flottant Divi, sans recharger toute la page.
- Conservation des modifications locales non enregistrées ; le formulaire WooCommerce ne renvoie que les champs modifiés pour préserver les sauvegardes faites dans l’autre éditeur.
- Mise à jour des contrôles natifs Divi et de l’aperçu avec les valeurs confirmées par le serveur. Les lectures commencées avant une sauvegarde locale ne peuvent pas annuler cette sauvegarde.
- Palettes WordPress, transparence, références de couleurs et métadonnées de polices préservées lors des actualisations. Réglages responsive Divi conservés.

## 1.16.1 — 2026-11-15

- Ouverture après ajout AJAX et Blocks confirmée avec le réglage serveur actuel, y compris sur une page mise en cache ; notifications dupliquées regroupées.
- Prise en charge de l’ajout classique sur fiche produit : indication de session à usage unique, sans rejouer l’ajout ni ouvrir après une simple actualisation.
- Réglages de style WooCommerce communs aux trois tailles d’écran, sans colonnes tablette/téléphone. Les surcharges responsive et contrôles natifs Divi restent préservés.

## 1.16.0 — 2026-11-15

- Configuration complète depuis la page WooCommerce existante, sans Divi, avec onglets Contenu, Design et Textes.
- Réglages partagés avec le module Divi 5 conservé ; sauvegardes partielles, héritage responsive, couleurs globales Divi et textes personnalisés préservés.
- Interface WordPress accessible et responsive, contrôles de couleurs natifs, sauvegarde protégée et notifications visibles.
- Divi devient facultatif dans les présentations, en-têtes et documentation. Les mécanismes du panier 1.15.42 restent conservés.

## 1.15.42 — 2026-11-15

- Actualisation AJAX du panier et du paiement classiques après les mutations réussies dans le tiroir : quantités, suppressions, coupons, recommandations et livraison.
- Réutilisation des événements natifs WooCommerce et conservation des choix de livraison confirmés ; lectures simples, erreurs et pages Blocks sans formulaire classique inchangées.
- README principal actualisé et documentation des catalogues embarqués corrigée.

## 1.15.41 — 2026-11-10

- Livraison : montant affiché uniquement lorsque chaque colis dispose d’un tarif confirmé ; états traduits pour les frais inconnus et l’absence de mode disponible.
- Détails personnalisés des produits simples affichés lorsqu’ils existent ; attributs complets et titre parent des variations conservés.
- Catalogues français France/Canada embarqués dans le ZIP et enregistrés auprès de WordPress à init, avec langue automatique et textes personnalisés préservés.

## 1.15.40 — 2026-11-09

- Retrait du libellé Livraison au-dessus de la liste pour un colis unique ; nom accessible et intitulés des colis multiples conservés.
- Lien Voir le panier décalé de 4 px vers le bas.
- Flèche de la liste légèrement décalée vers la gauche, avec sélection native et contraste forcé préservés.

## 1.15.39 — 2026-11-09

- Liste déroulante compacte des modes de livraison disponibles lorsqu’un colis possède plusieurs choix, avec tarifs WooCommerce et mode sélectionné.
- Sélection AJAX protégée et validée contre les tarifs courants, recalcul des totaux et conservation des choix des autres colis.
- Synchronisation avec le panier/paiement classique et les blocs WooCommerce, y compris entre modes de même prix. Restauration du choix confirmé en cas d’erreur.

## 1.15.38 — 2026-11-05

- Gris du scroller atténué : #d6d6db au repos, #bdbdc5 au survol. Largeur, comportement, contraste forcé et synchronisation conditionnelle du panier conservés.

## 1.15.37 — 2026-11-05

- Réouverture immédiate du panier déjà confirmé pendant 60 secondes si le cookie WooCommerce est identique et aucun événement ne l’invalide.
- Synchronisation sur événements WooCommerce/Blocks, stockage entre onglets, reprise de focus/visibilité et restauration de l’historique. Aucune boucle de polling.
- Contenu du tiroir préservé quand le HTML serveur est inchangé, pour conserver les détails ouverts, le focus et le défilement.
- Vérification initiale conservée pour les pages mises en cache ; erreurs et cookies indisponibles entraînent une revalidation.

## 1.15.36 — 2026-11-05

- Endpoints AJAX natifs WooCommerce pour les opérations du panier public, sans amorçage de l’administration WordPress. Anciennes routes conservées pour les pages en cache et intégrations.
- Recalcul explicite des totaux supprimé après une quantité positive déjà recalculée par l’API WooCommerce. Calcul conservé pour les lectures et quantités nulles.
- Nonces, validation, fragments, file de clics, Blocks, détails des variations et scroller clair conservés.

## 1.15.35 — 2026-11-05

- Titre des lignes variables limité au nom du produit parent.
- Tous les attributs sélectionnés figurent dans « Voir les détails », même lorsqu’ils apparaissent dans le nom natif de la variation.
- Aucun libellé, lien ou volet de détails sur les produits simples. Les métadonnées supplémentaires des variations restent formatées par WooCommerce.
- Barre de défilement fine conservée, gris éclairci (#c5c5cb ; survol #a4a4ad).

## 1.15.34 — 2026-11-05

- Barre de défilement du tiroir affinée, arrondie, piste transparente et flèches retirées dans les navigateurs WebKit compatibles.
- Défilement clavier, mode faible hauteur et couleurs forcées préservés.
- Aucun changement des calculs, validations ou mécanismes AJAX du panier.

## 1.15.33 — 2026-11-04

- « Voir les détails » ouvre la fiche produit lorsque la ligne ne contient pas de métadonnées WooCommerce.
- Le volet dépliant des variations et personnalisations est conservé. Aucun faux lien pour un produit sans URL visible.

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
