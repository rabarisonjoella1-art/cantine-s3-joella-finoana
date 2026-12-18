# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
|
| Étudiant A | Joella Rabarison | ETU004687 | rabarisonjoella1-art |
 Étudiant B | RAKOTONIRINA Finoana | ETU004819 | farisarakoto-wq(petite remarque le pc a céssé de fonctionné en plein commit)  |

Adresse du dépôt public : https://github.com/rabarisonjoella1-art/cantine-s3-joella-finoana



---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();
    $client = $donnees['client'] ?? '';

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET /
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();
```

- INSERT et UPDATE utilisent aussi execute().
- lastInsertId() permet de récupérer le numéro créé.
- SUM() permet de calculer un total.
- COALESCE() permet d'obtenir 0 quand il n'y a aucune ligne.
- Les dates au format AAAA-MM-JJ peuvent être comparées directement.

### Dates en PHP

```php
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');

$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;

$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);
```

Pour l'arrondi à la centaine supérieure :

- 4 950 → 5 000
- 5 000 → 5 000
- 5 001 → 5 100

---

## Nos décisions

- Nous avons utilisé PHP avec FlightPHP pour gérer les routes.
- Nous avons utilisé SQLite pour enregistrer les réservations.
- Nous avons séparé les routes, les modèles et les vues.
- Nous avons utilisé PDO pour communiquer avec la base de données.
- Nous avons utilisé des requêtes préparées pour les opérations SQL.
- Nous avons séparé les tâches entre les deux étudiants.
- Nous avons ajouté la réservation et l'annulation des réservations.
- Nous avons vérifié les dates, les couverts et les montants.
- Nous avons fait des tests avec le navigateur et les commandes SQLite.
- Nous avons utilisé Git pour enregistrer les modifications et partager le projet.

---

## Réponses aux questions de réflexion

### Niveau 1

**1.** Les contrôles du navigateur ne suffisent pas parce qu'un utilisateur peut les contourner. Il faut aussi vérifier les informations avec PHP avant de les enregistrer.

**2.** Nous avons exclu les réservations annulées dans le calcul des couverts déjà réservés. Sinon, les places d'une réservation annulée seraient toujours comptées et la disponibilité serait fausse.

**3.** Il faut vérifier les règles dans un ordre fixe pour afficher le bon message. Par exemple, si le nom est vide et que la date est incorrecte, le programme affiche le message de la première règle qui échoue.

### Niveau 2

**1.** Nous utilisons des nombres entiers parce que les nombres à virgule peuvent donner des erreurs de calcul. Par exemple, en PHP, `0.1 + 0.2 == 0.3` donne `false`. Avec les Ariary en entiers, les calculs sont plus simples.

**2.** Nous gardons la réservation avec le statut annulé pour conserver son historique. Si on la supprime, on perd le nom du client et les informations sur la réservation. On perd aussi les informations utiles pour vérifier le remboursement.

**3.** Nous utilisons la date comme paramètre pour pouvoir choisir la date pendant les tests. Cela permet de refaire les mêmes tests et de vérifier les remboursements sans dépendre de la date réelle du serveur.


---