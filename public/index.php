<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::route('POST /annuler/@id', function ($id) {

    $pdo = Database::connexion();

    $dateJour = $_POST['date_jour'] ?? '';
    $erreur = null;
    $message = null;
    $type = 'erreur';


    $requete = $pdo->prepare('SELECT * FROM reservations WHERE id = ?');
    $requete->execute([$id]);
    $reservation = $requete->fetch();


    if (!$reservation) {
        $erreur = 'R8 : numéro de réservation inconnu.';
    }


    elseif ($reservation['statut'] === 'annulee') {
        $erreur = 'R8 : cette réservation est déjà annulée.';
    }

    else {
        $jourActuel = DateTimeImmutable::createFromFormat('!Y-m-d', $dateJour);
        $debut = new DateTimeImmutable($reservation['date_debut']);

        if (!$jourActuel || $jourActuel->format('Y-m-d') !== $dateJour) {
            $erreur = 'Date du jour invalide.';
        } else {

         $ecart = (int) $jourActuel->diff($debut)->format('%r%a');

            if ($ecart < 0) {
                $erreur = 'R8 : cette réservation a déjà commencé. Annulation refusée.';
            } else {

                if ($ecart >= 7) {
                    $pourcentage = 100;
                } elseif ($ecart >= 3) {
                    $pourcentage = 50;
                } else {
                    $pourcentage = 0;
                }

                $remboursement = intdiv(
                    (int) $reservation['montant'] * $pourcentage,
                    100
                );


                $requete = $pdo->prepare("
                    UPDATE reservations
                    SET statut = 'annulee',
                        date_annulation = ?,
                        remboursement = ?
                    WHERE id = ?
                ");

                $requete->execute([
                    $dateJour,
                    $remboursement,
                    $id
                ]);

                $message = "Réservation annulée. Remboursement : "
                    . number_format($remboursement, 0, ',', ' ') . " Ar";

                $type = 'succes';
            }
        }
    }


    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),
        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),
        'message' => $message ?? $erreur,
        'type' => $type,
        'saisie' => [],
        'dateJour' => $dateJour,
    ]);

});

Flight::route('POST /reserver', function () {

    $pdo = Database::connexion();


    $client = trim($_POST['client'] ?? '');
    $menu = $_POST['menu'] ?? '';
    $couverts = $_POST['couverts'] ?? '';
    $dateDebut = $_POST['date_debut'] ?? '';
    $dateFin = $_POST['date_fin'] ?? '';
    $dateJour = $_POST['date_jour'] ?? '';
    $erreur = null;


    if (preg_match('/^.{1,40}$/us', $client) !== 1) {
        $erreur = 'R1 : le nom doit contenir entre 1 et 40 caractères.';
    }


    elseif (filter_var($couverts, FILTER_VALIDATE_INT) === false
        || (int) $couverts < 1
        || (int) $couverts > 50) {
        $erreur = 'R1 : le nombre de couverts doit être un entier entre 1 et 50.';
    }


    else {
        $requete = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = ?');
        $requete->execute([$menu]);

        if ((int) $requete->fetchColumn() === 0) {
            $erreur = 'R1 : le menu choisi n’existe pas.';
        }
    }


    if ($erreur !== null) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $erreur,
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => $dateJour,
        ]);
        return;
    }

    $dateDebutValide = false;
    $dateFinValide = false;

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateDebut)) {
        [$annee, $mois, $jour] = explode('-', $dateDebut);
        $dateDebutValide = checkdate((int) $mois, (int) $jour, (int) $annee);
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFin)) {
        [$annee, $mois, $jour] = explode('-', $dateFin);
        $dateFinValide = checkdate((int) $mois, (int) $jour, (int) $annee);
    }

    if (!$dateDebutValide || !$dateFinValide) {
        $erreur = 'R2 : les dates doivent être valides et au format AAAA-MM-JJ.';
    }


    elseif ($dateFin < $dateDebut) {
        $erreur = 'R2 : la date de fin doit être supérieure ou égale à la date de début.';
    }


    else {
        $debut = DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut);
        $fin = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFin);

        $duree = $debut->diff($fin)->days + 1;

        if ($duree > 5) {
            $erreur = 'R2 : la réservation ne peut pas dépasser 5 jours.';
        }
    }


    if ($erreur === null) {
        $jourActuel = DateTimeImmutable::createFromFormat('!Y-m-d', $dateJour);

        if ($jourActuel === false) {
            $erreur = 'R3 : la date du jour est invalide.';
        } elseif ($debut < $jourActuel->modify('+2 days')) {
            $erreur = 'R3 : la réservation doit commencer au moins 2 jours après la date du jour.';
        }
    }


    if ($erreur === null) {
        $verifier = $pdo->prepare("
            SELECT COALESCE(SUM(couverts), 0)
            FROM reservations
            WHERE statut = 'confirmee'
              AND date_debut <= ?
              AND date_fin >= ?
        ");

        for (
            $date = $debut;
            $date <= $fin;
            $date = $date->modify('+1 day')
        ) {
            $jour = $date->format('Y-m-d');

            $verifier->execute([$jour, $jour]);
            $totalExistant = (int) $verifier->fetchColumn();

            if ($totalExistant + (int) $couverts > 120) {
                $erreur = "R4 : la limite de 120 couverts est dépassée le $jour.";
                break;
            }
        }
    }


    if ($erreur !== null) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $erreur,
            'type' => 'erreur',
            'saisie' => $_POST,
            'dateJour' => $dateJour,
        ]);
        return;
    }


    $nombreRepas = (int) $couverts * $duree;


    $requete = $pdo->prepare('SELECT prix FROM menus WHERE code = ?');
    $requete->execute([$menu]);
    $prixUnitaire = (int) $requete->fetchColumn();

    $montant = $nombreRepas * $prixUnitaire;

    $ecart = $jourActuel->diff($debut)->days;

    if ($ecart >= 2 && $ecart <= 4) {
        $montant += intdiv($montant, 10);
    }


    if ($nombreRepas >= 100) {
    $montant -= intdiv($montant, 10);
    }


    $montant = intdiv($montant + 99, 100) * 100;

    $requete = $pdo->prepare("
        INSERT INTO reservations (
            client,
            menu,
            couverts,
            date_debut,
            date_fin,
            montant,
            statut,
            date_reservation,
            date_annulation,
            remboursement
        )
        VALUES (?, ?, ?, ?, ?, ?, 'confirmee', ?, NULL, 0)
    ");

    $requete->execute([
    $client,
    $menu,
    (int) $couverts,
    $dateDebut,
    $dateFin,
    $montant,
    $dateJour
    ]);


    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),
        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),
        'message' => "Réservation enregistrée avec succès ! Montant total : " . number_format($montant, 0, ',', ' ') . " Ar",
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => $dateJour,
    ]);

});
Flight::start();
