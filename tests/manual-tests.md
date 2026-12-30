# Tests manuels — Application Médiathèque

## 1. Authentification

| Test                                            | Résultat |
| ----------------------------------------------- | -------- |
| Accéder à la page de connexion                  | PASS     |
| Connexion avec des identifiants incorrects      | PASS     |
| Connexion avec des identifiants corrects        | PASS     |
| Conservation de la session après actualisation  | PASS     |
| Redirection vers le catalogue si déjà connecté  | PASS     |
| Déconnexion de l'utilisateur                    | PASS     |
| Accès au catalogue impossible après déconnexion | PASS     |

**Résultat : 7/7 tests réussis.**

## 2. Gestion des ouvrages

| Test                                                           | Résultat |
| -------------------------------------------------------------- | -------- |
| Ajouter un ouvrage avec des informations valides               | PASS     |
| Vérifier la validation des champs obligatoires                 | PASS     |
| Refuser un ISBN déjà existant                                  | PASS     |
| Vérifier la validation de la sélection des catégories          | PASS     |
| Rechercher un ouvrage par titre                                | PASS     |
| Rechercher un ouvrage par auteur                               | PASS     |
| Afficher aucun résultat pour une recherche sans correspondance | PASS     |
| Modifier les informations d'un ouvrage                         | PASS     |
| Modifier les catégories d'un ouvrage                           | PASS     |
| Supprimer un ouvrage et ses associations avec les catégories   | PASS     |

**Résultat : 10/10 tests réussis.**

## 3. Gestion des prêts

| Test                                                  | Résultat |
| ----------------------------------------------------- | -------- |
| Créer un prêt pour un adhérent actif                  | PASS     |
| Afficher le prêt avec les dates correctes             | PASS     |
| Diminuer le stock disponible après création d'un prêt | PASS     |
| Refuser un prêt lorsque le stock est épuisé           | PASS     |
| Enregistrer correctement le retour d'un ouvrage       | PASS     |
| Enregistrer la date réelle de retour                  | PASS     |
| Augmenter le stock disponible après un retour         | PASS     |
| Empêcher le retour du même prêt deux fois             | PASS     |
| Afficher correctement les statuts des prêts           | PASS     |

**Résultat : 9/9 tests réussis.**

---

## 4. Bilan général

| Module               | Tests réussis |
| -------------------- | ------------: |
| Authentification     |           7/7 |
| Gestion des ouvrages |         10/10 |
| Gestion des prêts    |         9/9   |
| **Total**            |     **26/26** |

**Conclusion :** Tous les tests manuels réalisés ont été validés. Les fonctionnalités principales de l'application Médiathèque fonctionnent conformément aux scénarios testés.
