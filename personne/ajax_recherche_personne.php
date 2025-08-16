<?php
include '../config.php';

$searchQuery = isset($_GET['search_query']) ? $_GET['search_query'] : '';
$searchType = isset($_GET['search_type']) ? $_GET['search_type'] : 'nom';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$results = [];

try {
    // Définir la requête SQL en fonction du type de recherche
    if (!empty($searchQuery)) {
        if ($searchType === 'nom') {
            $sql = "SELECT * FROM PERSONNE WHERE Nom LIKE :searchQuery LIMIT :limit OFFSET :offset";
        } elseif ($searchType === 'im') {
            $sql = "SELECT * FROM PERSONNE WHERE IM LIKE :searchQuery LIMIT :limit OFFSET :offset";
        } else {
            exit;
        }

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':searchQuery', "%$searchQuery%", PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Nombre total de résultats
        $countStmt = $conn->prepare("SELECT COUNT(*) FROM PERSONNE WHERE $searchType LIKE :searchQuery");
        $countStmt->bindValue(':searchQuery', "%$searchQuery%", PDO::PARAM_STR);
        $countStmt->execute();
        $totalRows = $countStmt->fetchColumn();
    } else {
        // Requête par défaut si pas de recherche
        $sql = "SELECT * FROM PERSONNE LIMIT :limit OFFSET :offset";
        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Nombre total de résultats sans filtre
        $countStmt = $conn->query("SELECT COUNT(*) FROM PERSONNE");
        $totalRows = $countStmt->fetchColumn();
    }

    $totalPages = ceil($totalRows / $limit);
} catch (PDOException $e) {
    echo "Erreur : " . $e->getMessage();
    exit;
}
?>

<table>
    <tr>
        <th>IM</th>
        <th>Nom</th>
        <th>Prénoms</th>
        <th>Date de Naissance</th>
        <th>Contact</th>
        <th>Statut</th>
        <th>Situation</th>
        <th>Nom du Conjoint</th>
        <th>Prénom du Conjoint</th>
        <th>Numéro de Tarif</th>
    </tr>
    <?php if (!empty($results)): ?>
        <?php foreach ($results as $result): ?>
            <tr>
                <td><?= htmlspecialchars($result['IM']) ?></td>
                <td><?= htmlspecialchars($result['Nom']) ?></td>
                <td><?= htmlspecialchars($result['Prenoms'] ?? '') ?></td>
                <td><?= htmlspecialchars($result['datenais']) ?></td>
                <td><?= htmlspecialchars($result['Contact']) ?></td>
                <td><?= $result['statut'] ? 'Vivant' : 'Décédé' ?></td>
                <td><?= htmlspecialchars($result['situation']) ?></td>
                <td><?= htmlspecialchars($result['NomConjoint']) ?></td>
                <td><?= htmlspecialchars($result['PrenomConjoint']) ?></td>
                <td><?= htmlspecialchars($result['num_tarif']) ?></td>
                <td>
                <button onclick="toggleEditForm('<?= $personne['IM'] ?>')" class="btn3"><img class="img_ic" src="../icone/modifier.png" alt=""><span class="overlay">MODIFIER</span></button>
                <a href="?supprimer=<?= $personne['IM'] ?>" onclick="return confirm('Confirmer la suppression ?')" class="btn3"><img class="img_ic" src="../icone/del.png" alt="" style="margin-left:30px;"><span class="overlay">SUPPRIMER</span></a>
                <!-- Formulaire de modification caché -->
                <div id="edit-form-<?= $personne['IM'] ?>" class="edit-form">
                    <h2>Modifier Personne</h2>
                    <form method="post">
                        <div class="form-group">
                       
                            <input type="hidden" name="IM" readonly value="<?= $personne['IM'] ?>">       


                            <label for="Nom-<?= $personne['IM'] ?>">Nom :</label>
                            <input type="text" id="Nom-<?= $personne['IM'] ?>" name="Nom" value="<?= $personne['Nom'] ?>" placeholder=" " required>

                            <label for="Prenoms-<?= $personne['IM'] ?>">Prénoms :</label>
                            <input type="text" id="Prenoms-<?= $personne['IM'] ?>" name="Prenoms" value="<?= $personne['Prenoms'] ?>" placeholder=" " required>
                        </div>

                        <div class="form-group" style="margin-left:20px;">
                            <label for="datenais-<?= $personne['IM'] ?>">Date de Naissance :</label>
                            <input type="date" id="datenais-<?= $personne['IM'] ?>" name="datenais" value="<?= $personne['datenais'] ?>" placeholder=" " required style="width:max-content;"max="1965-12-31">
                            
                            
    <label for="Contact-<?= $personne['IM'] ?>" style="margin-left:20px;">Contact :</label>
    <input type="text" id="Contact-<?= $personne['IM'] ?>" name="Contact" value="<?= $personne['Contact'] ?>" 
           placeholder="03X XX XXX XX" required pattern="\d{3}\s?\d{2}\s?\d{3}\s?\d{2}" 
           title="Le numéro de contact doit respecter le format 03X XX XXX XX." maxlength="13">
</div>

                        <div class="form-group" style="margin-left:50px;">
                            <label for="statut-<?= $personne['IM'] ?>">Statut :</label>
                            <select id="statut-<?= $personne['IM'] ?>" name="statut" required style="width:max-content;">
                                <option value="1" <?= $personne['statut'] ? 'selected' : '' ?>>Vivant</option>
                                <option value="0" <?= !$personne['statut'] ? 'selected' : '' ?>>Décédé</option>
                            </select>

                            <label for="situation-<?= $personne['IM'] ?>" style="margin-left:100px;">Situation :</label>
                            <select id="situation-<?= $personne['IM'] ?>" name="situation" required style="width:max-content;">                                
                            <option value="Marie(e)" <?= $personne['situation'] === 'Marie(e)' ? 'selected' : '' ?>>Marié(e)</option>
                            <option value="Veuf(ve)" <?= $personne['situation'] === 'Veuf(ve)' ? 'selected' : '' ?>>Veuf(ve)</option>
                            <option value="Divorce(e)" <?= $personne['situation'] === 'Divorce(e)' ? 'selected' : '' ?>>Divorcé(e)</option>
                            </select>
                        </div>

                        <div class="form-group" style="margin-left:10px;">
                            <label for="NomConjoint-<?= $personne['IM'] ?>">Nom du Conjoint :</label>
                            <input type="text" id="NomConjoint-<?= $personne['IM'] ?>" name="NomConjoint" value="<?= $personne['NomConjoint'] ?>" placeholder=" ">

                            <label style="margin-left:100px;" for="PrenomConjoint-<?= $personne['IM'] ?>">Prénom du Conjoint :</label>
                            <input type="text" id="PrenomConjoint-<?= $personne['IM'] ?>" name="PrenomConjoint" value="<?= $personne['PrenomConjoint'] ?>" placeholder=" ">
                        </div>

                        <div class="form-group" style="margin-left:0px;">
                            <label for="num_tarif-<?= $personne['IM'] ?>">Numéro de Tarif :</label>
                            <select id="num_tarif-<?= $personne['IM'] ?>" name="num_tarif" required>
                                <option value="">Sélectionnez un numéro de tarif</option>
                                <?php foreach ($tarifs as $tarif): ?>
                                    <option value="<?= $tarif ?>" <?= $tarif === $personne['num_tarif'] ? 'selected' : '' ?>><?= $tarif ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="bouton">
                            <button type="submit" name="modifier" class="btn">Enregistrer</button>
                            <button class="btn1" type="button" onclick="toggleEditForm('<?= $personne['IM'] ?>')">Annuler</button>
                        </div>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr>
            <td colspan="10" style="text-align: center;">Aucun résultat trouvé.</td>
        </tr>
    <?php endif; ?>
</table>

<div class="pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="#" class="pagination-link" data-page="<?= $i ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>