# BitFusion Identity Engine V3

BitFusion Identity Engine V3 est un projet expérimental de comparaison de textes et de fichiers.

L'objectif est de visualiser non seulement la similarité entre deux informations, mais également la manière dont elles ont évolué.

---

## Démo en ligne

https://www.p3rch3.net/bitfusion_identity.html

---

## Fonctionnalités

### Similarité classique

- Distance de Levenshtein
- Préfixe commun
- LCS (Longest Common Substring)

### Identity XOR

Mesure la proportion d'information conservée entre deux textes.

Exemple :

```text
bonjour
bonjoure

Identity ≈ élevée
```

---

### Mutation Rate

Mesure le taux de transformation entre deux informations.

```text
chat
chien

Mutation importante
```

---

### XOR Entropy

Évalue l'intensité des différences observées entre deux textes.

Plus l'entropie est élevée, plus les transformations sont importantes.

---

### ADN Informationnel

Visualisation simple des caractères conservés ou modifiés.

```text
Yann
Ya2n

🟩🟩🟥🟩
```

---

### Radar Multi-Dimensionnel

Visualisation simultanée de plusieurs métriques :

- Similarity
- Levenshtein
- Identity
- Mutation
- Entropy
- LCS

---

### Onde Dynamique

Visualisation animée de la résonance globale calculée entre deux informations.

---

### Sphère 3D

Représentation graphique pilotée par les métriques calculées.

---

## Cas d'utilisation

- Comparaison de README
- Comparaison de versions de code
- Analyse de documents
- Étude de transformations textuelles
- Visualisation pédagogique des différences

---

## Exemples

```text
hello world
hello word
```

```text
README_old.md
README_new.md
```

```text
Version A
Version B
```

---

## Philosophie

BitFusion ne cherche pas uniquement à répondre :

```text
"Les deux textes sont-ils identiques ?"
```

mais plutôt :

```text
"Quelle quantité d'information a survécu ?"

"Quelle quantité a muté ?"

"Comment visualiser cette transformation ?"
```

---

## Technologies

- HTML5
- CSS3
- JavaScript
- Three.js

---

## Licence

MIT License
