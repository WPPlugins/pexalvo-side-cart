# Pexalvo Side Cart

## 1.19.12

- Les nouvelles installations ouvrent le panier à gauche sur 480 px avec un lanceur transparent, un sac bleu marine, des compteurs jaunes et un bouton flottant violet. Les ventes croisées reprennent la palette et les notifications de coupon passent à 14 px. Les sites déjà installés conservent leurs réglages, même partiels.
- Sur les petits écrans, l’indication « Saisir le code promo » reste lisible à 320 px. Le code saisi conserve sa taille.

## 1.19.11

- L’icône choisie dans « Lanceur » est commune au menu, au shortcode, au module Divi, au bouton flottant, à l’en-tête et au panier vide. Le choix du lanceur par taille d’écran prime sur les anciens choix locaux, y compris l’attribut icon du shortcode. Les couleurs et les dimensions restent propres à chaque emplacement.

## 1.19.10

- La rubrique « Panier vide » permet de choisir le chariot, le sac ou le panier, la couleur de l’icône et le fond du cercle. Le résultat est visible dans l’aperçu WordPress. Divi 5 propose les mêmes choix par taille d’écran.

## 1.19.9

- Le nombre d’articles et le titre du panier partagent la même ligne de base. Le sélecteur des modes de livraison est plus compact.

## 1.19.8

- Le bouton d’ajout des suggestions reprend le style compact des offres. La zone de clic reste étendue et les commandes des variantes conservent leur présentation.

## 1.19.7

- La corbeille passe de 19 à 16 px, avec la même zone de clic et le même alignement sur le prix. Les flèches des listes de pays et de provinces sont décalées vers l’intérieur du champ.

## 1.19.6

- La corbeille, plus claire, s’aligne sur le prix de chaque article. Les suggestions prennent moins de hauteur. La taille du sous-total et de la livraison diminue pour mieux distinguer le total.

## 1.19.5

- Le titre du panier, les noms et les prix des articles passent en caractères normaux. Les photos, les textes des lignes, le titre des suggestions et le total sont plus petits. Les dimensions personnalisées de Style Pro restent prioritaires.

## 1.19.4

- Seule la liste des articles défile quand la hauteur le permet. Les lignes sont plus rapprochées et la barre de défilement retrouve son gris clair. Les formulaires restent accessibles sur les écrans très courts.

## 1.19.3

- Le panier adapte le contraste des actions et accepte des textes et quantités plus longs sur mobile. La rotation des suggestions s’arrête pendant le choix des options. Le parcours clavier inclut les panneaux dépliables et les erreurs sont annoncées en priorité.

## 1.19.2

- Les noms et images des articles reprennent les dimensions des offres. Le prix apparaît au-dessus du sélecteur de quantité réduit et de la corbeille. Les suggestions se rapprochent de l’offre, et la livraison du sous-total.

## 1.19.1

- Le panier occupe de nouveau toute la hauteur de l’écran. Le bouton flottant retrouve ses dimensions et sa pastille d’origine. Dans le menu, le compteur reste attaché à l’icône. Les réglages enregistrés restent prioritaires.

## 1.19.0

- Panier compact avec la quantité à côté du titre, des recommandations navigables par flèches et un récapitulatif détaillé. Les commandes de paiement restent accessibles dans les paniers longs. Les réglages enregistrés sont conservés.

## 1.18.9

- Carrousel de ventes croisées plus compact. Les points de navigation partagent la ligne du titre quand la place le permet. Le bouton d’ajout reste à côté du produit sur mobile. Dans Pro, le formulaire de choix des options conserve toute la largeur une fois ouvert.

## 1.18.8

- Icône de sac Pexalvo actualisée dans le menu WordPress, y compris dans le sous-menu WooCommerce des anciennes versions Pro.

## 1.18.7 — 2026-12-19

- Accès direct à Side Cart depuis le menu WordPress avec l’icône officielle du panier. Le même lien devient Side Cart Pro avec Pro 1.6.9 ou une version ultérieure.
- Conservation de l’adresse des réglages, des droits WooCommerce et de l’ancien accès pendant une mise à jour en deux étapes.

## 1.18.6 — 2026-12-19

- Validation des réglages, du shortcode et des clés du panier, gestion des produits absents et des catalogues illisibles.
- Prise en charge des quantités fractionnaires via WooCommerce et contrôle des sites à la désinstallation multisite.

## 1.18.5 — 2026-12-19

- L’administration occupe la largeur disponible entre le menu et les marges de WordPress, y compris sur grand écran.

## 1.18.4 — 2026-12-19

- Précision des types des réglages, du panier, des traductions et des callbacks de Divi 5.
- Transmission explicite des données aux deux modèles. Conservation du compteur et du rendu AJAX lorsque le panier est vide ou fractionnaire.
- Vérification des services WooCommerce disponibles et des API facultatives avant utilisation.

## 1.18.3 — 2026-12-19

- Le panier utilise un modèle à variables locales pour le premier affichage et les mises à jour AJAX. Les icônes sont filtrées à la sortie.
- La navigation vérifie l’onglet demandé. Les validations, les quantités et les fragments passent par le service de filtres WooCommerce.
- Retrait de toutes les directives de suppression PHP_CodeSniffer.

## 1.18.2 — 2026-12-19

- Les extensions peuvent placer leurs liens sous la barre principale grâce à `pexalvo_admin_navigation_tabs` et `pexalvo_after_admin_navigation`. Les pages restent accessibles par leur URL habituelle.

## 1.18.1 — 2026-12-19

- Ajout des points d’intégration `pexalvo_admin_identity` et `pexalvo_before_admin_overview`. Le menu et le bandeau suivent l’édition active. Les onglets, les options et le panier restent communs.

## 1.18.0 — 2026-12-18

- Add extension points for the admin tabs, dashboard and drawer. Share the existing AJAX queue, session checks and cart response with extensions.
- Discard optional promotional lines when their provider is unavailable. Leave ordinary cart lines and the built-in gift unchanged.

## 1.17.2 — 2026-12-16

- Retrait du logo dans le bandeau des réglages. Le dessin du panier et le fond lavande sont conservés.

## 1.17.1 — 2026-12-16

- Le bandeau des quatre onglets reprend l’illustration et les couleurs de la fiche Pexalvo Side Cart. Le badge de version est plus contrasté et le texte passe sous le visuel sur téléphone.

## 1.17.0 — 2026-12-15

- Administration avec navigation horizontale et vue d’ensemble des réglages enregistrés.
- Aperçu du panier rempli ou vide et copie du code court.
- Réglages regroupés par tâche, accès à l’enregistrement pendant le défilement et indication des modifications en attente.

## 1.16.27 — 2026-12-15

- Retrait du bouton de pause des recommandations, y compris dans les anciens fragments du panier. Le défilement automatique et les points de navigation sont conservés.

## 1.16.26 — 2026-12-15

- Utilisation du pas de quantité WooCommerce dans le tiroir, avec validation partagée entre AJAX et la Store API.
- Conservation des actions en attente et du focus clavier pendant les mises à jour, y compris les lectures en arrière-plan.
- Respect des points de rupture actifs de Divi 5 et de leurs valeurs héritées.
- Préservation des catalogues personnalisés et réparation des fichiers de langue manquants.
- Filtrage des ventes croisées invisibles avant application de la limite et restauration de la pause du carrousel.

## 1.16.25 — 2026-11-26

- Affichage de « Calculée à la caisse » lorsque le tarif à zéro reste provisoire ou que le total contredit le tarif de livraison sélectionné.

## 1.16.24 — 2026-11-26

- Affichage du dernier tiroir confirmé pendant la vérification en arrière-plan.
- Vérification légère du panier, des coupons et des choix de livraison avant de demander le HTML complet.
- Regroupement des notifications WooCommerce et réponse légère quand le tiroir reste fermé.

## 1.16.23 — 2026-11-25

- Allègement de la première lecture AJAX du panier et conservation du HTML identique.
- Chargement du contrôleur de carrousel selon le réglage des ventes croisées.

## 1.16.22 — 2026-11-24

- Remove three obsolete translation strings and the unused legacy Divi detection method.

## 1.16.21 — 2026-11-24

- Preserve keyboard actions and focus during side cart updates.
- Respect customized and additional Divi 5 breakpoints for the drawer and launchers.
- Apply classic WooCommerce quantity validation to the side cart with or without Blocks.
- Preserve external translation files and restore missing bundled files at the same version.
- Filter hidden cross-sells before applying the limit and allow shoppers to pause automatic rotation.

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
