# Slide Crafter Reborn — Mode d'emploi

*Version 2.1.1*

## Créer un slider
1. **Sliders → Ajouter**, donnez un titre.
2. Choisissez la **source** : cartes HTML manuelles, derniers contenus WordPress, ou produits WooCommerce mis en avant. Les produits masqués du catalogue, et les produits non publiés, sont écartés. Quelqu'un qui ne peut pas publier enregistre, duplique et importe le slider comme brouillon.
3. Ajoutez des cartes : **Insérer un modèle** pour une carte prête à l'emploi, **Image** pour choisir une image dans la médiathèque (elle remplace la première image de la carte, sinon elle est insérée), glissez la poignée pour réordonner.
4. Réglez le slider dans la colonne de droite. L'**aperçu en direct** utilise exactement le même code que le site ; les boutons Ordinateur / Tablette / Mobile permettent de vérifier chaque affichage.
5. **Enregistrer le slider** (ou Ctrl/⌘ + S). Copiez le shortcode, ou utilisez le bloc *Slide Crafter*.

## Responsive
Le nombre de cartes se règle séparément pour ordinateur, tablette et mobile. Les seuils suivent la **largeur du slider lui-même** (moins de 560 px = mobile, 560–899 px = tablette). Les effets à une carte à la fois (fondu, cube, retournement, cartes empilées) n'affichent toujours qu'une seule carte.

## Apparences
*Épuré*, *Classique* (l'ancien cadre, conservé pour les sliders existants) et *Sombre*, plus une couleur d'accent. Depuis le thème : `.scr-slider { --scr-accent: #c2185b; }`.

## Emporter un slider
Dans l’écran du slider, ou avec **Exporter** dans la liste des sliders, un fichier `.zip` est téléchargé : les réglages, les cartes, et les images de la médiathèque citées dans les cartes (`src` et `srcset`). Une adresse externe reste une adresse : elle n’est pas téléchargée.

Sur la liste des sliders, **Importer un slider** envoie ce fichier. Un nouveau slider est créé. Les images déjà présentes (même contenu) sont réutilisées. Si le site refuse un fichier, en particulier un SVG, la carte est créée quand même et le nom du fichier est indiqué pour le remplacer. Les sources « articles » et « produits » ne copient que les réglages.

## CSS personnalisé
Les règles s'appliquent uniquement dans les cartes de ce slider : `.titre { color: red; }` stylise `.titre` dans chaque carte ; `& { border-radius: 16px; }` (ou de simples déclarations) stylise l'enveloppe de la carte. Seules les propriétés listées sous le champ sont acceptées. `position: fixed` et `position: sticky` sont refusées.
