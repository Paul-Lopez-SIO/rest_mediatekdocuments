<?php
include_once("AccessBDD.php");

/**
 * Classe de construction des requêtes SQL
 * hérite de AccessBDD qui contient les requêtes de base
 * Pour ajouter une requête :
 * - créer la fonction qui crée une requête (prendre modèle sur les fonctions 
 *   existantes qui ne commencent pas par 'traitement')
 * - ajouter un 'case' dans un des switch des fonctions redéfinies 
 * - appeler la nouvelle fonction dans ce 'case'
 */
class MyAccessBDD extends AccessBDD {
	    
    /**
     * constructeur qui appelle celui de la classe mère
     */
    public function __construct(){
        try{
            parent::__construct();
        }catch(\Exception $e){
            throw $e;
        }
    }

    /**
     * demande de recherche
     * @param string $table
     * @param array|null $champs nom et valeur de chaque champ
     * @return array|null tuples du résultat de la requête ou null si erreur
     * @override
     */	
    protected function traitementSelect(string $table, ?array $champs) : ?array{
        switch($table){  
            case "livre" :
                return $this->selectAllLivres();
            case "dvd" :
                return $this->selectAllDvd();
            case "revue" :
                return $this->selectAllRevues();
            case "exemplaire" :
                return $this->selectExemplairesRevue($champs);
            case "genre" :
            case "public" :
            case "rayon" :
            case "etat" :
                // select portant sur une table contenant juste id et libelle
                return $this->selectTableSimple($table);
            case "" :
                // return $this->uneFonction(parametres);
            default:
                // cas général
                return $this->selectTuplesOneTable($table, $champs);
        }	
    }

    /**
     * demande d'ajout (insert)
     * @param string $table
     * @param array|null $champs nom et valeur de chaque champ
     * @return int|null nombre de tuples ajoutés ou null si erreur
     * @override
     */	
    protected function traitementInsert(string $table, ?array $champs) : ?int{
        switch($table){
            case "livre" :
                return $this->insertNouveauLivre($champs);
            case "dvd" :
                return $this->insertNouveauDvd($champs);
            case "revue" :
                return $this->insertNouveauRevue($champs);
            default:                    
                // cas général
                return $this->insertOneTupleOneTable($table, $champs);	
        }
    }
    
    /**
     * demande de modification (update)
     * @param string $table
     * @param string|null $id
     * @param array|null $champs nom et valeur de chaque champ
     * @return int|null nombre de tuples modifiés ou null si erreur
     * @override
     */	
    protected function traitementUpdate(string $table, ?string $id, ?array $champs) : ?int{
        switch($table){
            case "livre" :
                return $this->updateLivre($champs);
            case "dvd" :
                return $this->updateDvd($champs);
            case "revue" :
                return $this->updateRevue($champs);
            default:                    
                // cas général
                return $this->updateOneTupleOneTable($table, $id, $champs);
        }	
    }  
    
    /**
     * demande de suppression (delete)
     * @param string $table
     * @param array|null $champs nom et valeur de chaque champ
     * @return int|null nombre de tuples supprimés ou null si erreur
     * @override
     */	
    protected function traitementDelete(string $table, ?array $champs) : ?int{
        switch($table){
            case "livre" :
                return $this->deleteLivre($champs);
            case "dvd" :
                return $this->deleteDvd($champs);
            case "revue" :
                return $this->deleteRevue($champs);   
            default:                    
                // cas général
                return $this->deleteTuplesOneTable($table, $champs);	
        }
    }	    
        
    /**
     * récupère les tuples d'une seule table
     * @param string $table
     * @param array|null $champs
     * @return array|null 
     */
    private function selectTuplesOneTable(string $table, ?array $champs) : ?array{
        if(empty($champs)){
            // tous les tuples d'une table
            $requete = "select * from $table;";
            return $this->conn->queryBDD($requete);  
        }else{
            // tuples spécifiques d'une table
            $requete = "select * from $table where ";
            foreach ($champs as $key => $value){
                $requete .= "$key=:$key and ";
            }
            // (enlève le dernier and)
            $requete = substr($requete, 0, strlen($requete)-5);	          
            return $this->conn->queryBDD($requete, $champs);
        }
    }	

    /**
     * demande d'ajout (insert) d'un tuple dans une table
     * @param string $table
     * @param array|null $champs
     * @return int|null nombre de tuples ajoutés (0 ou 1) ou null si erreur
     */	
    protected function insertOneTupleOneTable(string $table, ?array $champs) : ?int{
        if(empty($champs)){
            return null;
        }
        // construction de la requête
        $requete = "insert into $table (";
        foreach ($champs as $key => $value){
            $requete .= "$key,";
        }
        // (enlève la dernière virgule)
        $requete = substr($requete, 0, strlen($requete)-1);
        $requete .= ") values (";
        foreach ($champs as $key => $value){
            $requete .= ":$key,";
        }
        // (enlève la dernière virgule)
        $requete = substr($requete, 0, strlen($requete)-1);
        $requete .= ");";
        return $this->conn->updateBDD($requete, $champs);
    }
    /**
     * demande d'ajout (insert) d'un livre, en ajoutant les données table par table.
     * @param array $livre
     * @return int|null nombre de tuples ajoutés (0 ou 1) ou null si erreur
     */	
public function insertNouveauLivre(array $livre): ?int {
    try {
        ///Insérer dans document
        $documentData = [
            'id' => $livre['Id'],
            'titre' => $livre['Titre'],
            'image' => $livre['Image'] ?? '',
            'idRayon' => $livre['IdRayon'],
            'idPublic' => $livre['IdPublic'],
            'idGenre' => $livre['IdGenre']
        ];
        $this->insertOneTupleOneTable('document', $documentData);

        ///Insérer dans livres_dvd
        $this->insertOneTupleOneTable('livres_dvd', ['id' => $livre['Id']]);

        ///Insérer dans livre
        $livreData = [
            'id' => $livre['Id'],
            'ISBN' => $livre['Isbn'],
            'auteur' => $livre['Auteur'],
            'collection' => $livre['Collection'] ?? ''
        ];
        return $this->insertOneTupleOneTable('livre', $livreData);
    } catch (Exception $e) {
        error_log("Erreur : " . $e->getMessage());
        return null;
    }
}
    /**
     * demande d'ajout (insert) d'un dvd, en ajoutant les données table par table.
     * @param array $dvd
     * @return int|null nombre de tuples ajoutés (0 ou 1) ou null si erreur
     */	
public function insertNouveauDvd(array $dvd): ?int {
    try {
        ///Insérer dans document
        $documentData = [
            'id' => $dvd['Id'],
            'titre' => $dvd['Titre'],
            'image' => $dvd['Image'] ?? '',
            'idRayon' => $dvd['IdRayon'],
            'idPublic' => $dvd['IdPublic'],
            'idGenre' => $dvd['IdGenre']
        ];
        $this->insertOneTupleOneTable('document', $documentData);

        ///Insérer dans livres_dvd
        $this->insertOneTupleOneTable('livres_dvd', ['id' => $dvd['Id']]);

        ///Insérer dans dvd
        $dvdData = [
            'id' => $dvd['Id'],
            'duree' => $dvd['Duree'],
            'realisateur' => $dvd['Realisateur'],
            'synopsis' => $dvd['Synopsis'] ?? ''
        ];
        return $this->insertOneTupleOneTable('dvd', $dvdData);
    } catch (Exception $e) {
        error_log("Erreur : " . $e->getMessage());
        return null;
    }
}
    /**
     * demande d'ajout (insert) d'une revue, en ajoutant les données table par table.
     * @param array $revue
     * @return int|null nombre de tuples ajoutés (0 ou 1) ou null si erreur
     */	
public function insertNouveauRevue(array $revue): ?int {
    try {
        ///Insérer dans document
        $documentData = [
            'id' => $revue['Id'],
            'titre' => $revue['Titre'],
            'image' => $revue['Image'] ?? '',
            'idRayon' => $revue['IdRayon'],
            'idPublic' => $revue['IdPublic'],
            'idGenre' => $revue['IdGenre']
        ];
        $this->insertOneTupleOneTable('document', $documentData);

        ///Insérer dans revues
        $revueData = [
            'id' => $revue['Id'],
            'periodicite' => $revue['Periodicite'],
            'delaiMiseADispo' => $revue['DelaiMiseADispo']
        ];
        return $this->insertOneTupleOneTable('revue', $revueData);
    } catch (Exception $e) {
        error_log("Erreur : " . $e->getMessage());
        return null;
    }
}
    /**
     * demande de modification (update) d'un tuple dans une table
     * @param string $table
     * @param string\null $id
     * @param array|null $champs 
     * @return int|null nombre de tuples modifiés (0 ou 1) ou null si erreur
     */	
    private function updateOneTupleOneTable(string $table, ?string $id, ?array $champs) : ?int {
        if(empty($champs)){
            return null;
        }
        if(is_null($id)){
            return null;
        }
        // construction de la requête
        $requete = "update $table set ";
        foreach ($champs as $key => $value){
            $requete .= "$key=:$key,";
        }
        // (enlève la dernière virgule)
        $requete = substr($requete, 0, strlen($requete)-1);				
        $champs["id"] = $id;
        $requete .= " where id=:id;";		
        return $this->conn->updateBDD($requete, $champs);	        
    }
    /**
     * demande de modification (update) d'un livre, en ajoutant les données table par table.
     * @param array $livre
     * @return int|null nombre de tuples ajoutés (0 ou 1) ou null si erreur
     */	    
public function updateLivre(array $livre): ?int{
    try {
        ///Insérer dans document
        $documentData = [
            'titre' => $livre['Titre'],
            'image' => $livre['Image'] ?? '',
            'idRayon' => $livre['IdRayon'],
            'idPublic' => $livre['IdPublic'],
            'idGenre' => $livre['IdGenre']
        ];
        $this->updateOneTupleOneTable('document', $livre['Id'], $documentData);

        ///Insérer dans livre
        $livreData = [
            'id' => $livre['Id'],
            'ISBN' => $livre['Isbn'],
            'auteur' => $livre['Auteur'],
            'collection' => $livre['Collection'] ?? ''
        ];
        return $this->updateOneTupleOneTable('livre', $livre['Id'], $livreData);
    } catch (Exception $e) {
        error_log("Erreur : " . $e->getMessage());
        return null;
    }    
}
    /**
     * demande de modification (update) d'un dvd, en ajoutant les données table par table.
     * @param array $dvd
     * @return int|null nombre de tuples ajoutés (0 ou 1) ou null si erreur
     */	    
public function updateDvd(array $dvd): ?int{
    try {
        ///Insérer dans document
        $documentData = [
            'titre' => $dvd['Titre'],
            'image' => $dvd['Image'] ?? '',
            'idRayon' => $dvd['IdRayon'],
            'idPublic' => $dvd['IdPublic'],
            'idGenre' => $dvd['IdGenre']
        ];
        $this->updateOneTupleOneTable('document', $dvd['Id'], $documentData);

        ///Insérer dans dvd
        $dvdData = [
            'id' => $dvd['Id'],
            'duree' => $dvd['Duree'],
            'realisateur' => $dvd['Realisateur'],
            'synopsis' => $dvd['Synopsis'] ?? ''
        ];
        return $this->updateOneTupleOneTable('dvd', $dvd['Id'], $dvdData);
    } catch (Exception $e) {
        error_log("Erreur : " . $e->getMessage());
        return null;
    }
}
    /**
     * demande de modification (update) d'une revue, en ajoutant les données table par table.
     * @param array $revue
     * @return int|null nombre de tuples ajoutés (0 ou 1) ou null si erreur
     */	    
public function updateRevue(array $revue): ?int{
    try {
        ///Insérer dans document
        $documentData = [
            'titre' => $revue['Titre'],
            'image' => $revue['Image'] ?? '',
            'idRayon' => $revue['IdRayon'],
            'idPublic' => $revue['IdPublic'],
            'idGenre' => $revue['IdGenre']
        ];
        $this->updateOneTupleOneTable('document', $revue['Id'], $documentData);

        ///Insérer dans revue
        $revueData = [
            'id' => $revue['Id'],
            'periodicite' => $revue['Periodicite'],
            'delaiMiseADispo' => $revue['DelaiMiseADispo']
        ];
        return $this->updateOneTupleOneTable('revue', $revue['Id'], $revueData);
    } catch (Exception $e) {
        error_log("Erreur : " . $e->getMessage());
        return null;
    }
}
    /**
     * demande de suppression (delete) d'un ou plusieurs tuples dans une table
     * @param string $table
     * @param array|null $champs
     * @return int|null nombre de tuples supprimés ou null si erreur
     */
    private function deleteTuplesOneTable(string $table, ?array $champs) : ?int{
        if(empty($champs)){
            return null;
        }
        // construction de la requête
        $requete = "delete from $table where ";
        foreach ($champs as $key => $value){
            $requete .= "$key=:$key and ";
        }
        // (enlève le dernier and)
        $requete = substr($requete, 0, strlen($requete)-5);   
        return $this->conn->updateBDD($requete, $champs);	        
    }
    /**
     * demande de suppression (delete) d'un livre.
     * @param array $livre
     * @return int|null nombre de tuples ajoutés (0 ou 1) ou null si erreur
     */	
    public function deleteLivre(array $livre): ?int{
    try {
        if (!isset($livre['Id'])) {
            error_log("Erreur : ID du livre manquant.");
            return null;
        }
        $id = $livre['Id'];

        $resultLivre = $this->deleteTuplesOneTable('livre', ['id' => $id]);
        if ($resultLivre === null) {
            return null;
        }

        $resultLivresDvd = $this->deleteTuplesOneTable('livres_dvd', ['id' => $id]);
        if ($resultLivresDvd === null) {
            return null;
        }

        $resultDocument = $this->deleteTuplesOneTable('document', ['id' => $id]);
        if ($resultDocument === null) {
            return null;
        }

        return $resultDocument;
    } catch (Exception $e) {
        error_log("Erreur dans deleteLivre : " . $e->getMessage());
        return null;
    }
}
    /**
     * demande de suppression (delete) d'un dvd.
     * @param array $dvd
     * @return int|null nombre de tuples ajoutés (0 ou 1) ou null si erreur
     */	
public function deleteDvd(array $dvd): ?int{
    try {
        if (!isset($dvd['Id'])) {
            error_log("Erreur : ID du dvd manquant.");
            return null;
        }
        $id = $dvd['Id'];

        $resultDvd = $this->deleteTuplesOneTable('dvd', ['id' => $id]);
        if ($resultDvd === null) {
            return null;
        }

        $resultLivresDvd = $this->deleteTuplesOneTable('livres_dvd', ['id' => $id]);
        if ($resultLivresDvd === null) {
            return null;
        }

        $resultDocument = $this->deleteTuplesOneTable('document', ['id' => $id]);
        if ($resultDocument === null) {
            return null;
        }

        return $resultDocument;
    } catch (Exception $e) {
        error_log("Erreur dans deleteDvd : " . $e->getMessage());
        return null;
    }
}
    /**
     * demande de suppression (delete) d'une revue.
     * @param array $revue
     * @return int|null nombre de tuples ajoutés (0 ou 1) ou null si erreur
     */	
public function deleteRevue(array $revue): ?int{
    try {
        if (!isset($revue['Id'])) {
            error_log("Erreur : ID de la revue manquant.");
            return null;
        }
        $id = $revue['Id'];

        $resultRevue = $this->deleteTuplesOneTable('revue', ['id' => $id]);
        if ($resultRevue === null) {
            return null;
        }

        $resultDocument = $this->deleteTuplesOneTable('document', ['id' => $id]);
        if ($resultDocument === null) {
            return null;
        }

        return $resultDocument;
    } catch (Exception $e) {
        error_log("Erreur dans deleteRevue : " . $e->getMessage());
        return null;
    }
}
    /**
     * récupère toutes les lignes d'une table simple (qui contient juste id et libelle)
     * @param string $table
     * @return array|null
     */
    private function selectTableSimple(string $table) : ?array{
        $requete = "select * from $table order by libelle;";		
        return $this->conn->queryBDD($requete);	    
    }
    
    /**
     * récupère toutes les lignes de la table Livre et les tables associées
     * @return array|null
     */
    private function selectAllLivres() : ?array{
        $requete = "Select l.id, l.ISBN, l.auteur, d.titre, d.image, l.collection, ";
        $requete .= "d.idrayon, d.idpublic, d.idgenre, g.libelle as genre, p.libelle as lePublic, r.libelle as rayon ";
        $requete .= "from livre l join document d on l.id=d.id ";
        $requete .= "join genre g on g.id=d.idGenre ";
        $requete .= "join public p on p.id=d.idPublic ";
        $requete .= "join rayon r on r.id=d.idRayon ";
        $requete .= "order by titre ";		
        return $this->conn->queryBDD($requete);
    }	

    /**
     * récupère toutes les lignes de la table DVD et les tables associées
     * @return array|null
     */
    private function selectAllDvd() : ?array{
        $requete = "Select l.id, l.duree, l.realisateur, d.titre, d.image, l.synopsis, ";
        $requete .= "d.idrayon, d.idpublic, d.idgenre, g.libelle as genre, p.libelle as lePublic, r.libelle as rayon ";
        $requete .= "from dvd l join document d on l.id=d.id ";
        $requete .= "join genre g on g.id=d.idGenre ";
        $requete .= "join public p on p.id=d.idPublic ";
        $requete .= "join rayon r on r.id=d.idRayon ";
        $requete .= "order by titre ";	
        return $this->conn->queryBDD($requete);
    }	

    /**
     * récupère toutes les lignes de la table Revue et les tables associées
     * @return array|null
     */
    private function selectAllRevues() : ?array{
        $requete = "Select l.id, l.periodicite, d.titre, d.image, l.delaiMiseADispo, ";
        $requete .= "d.idrayon, d.idpublic, d.idgenre, g.libelle as genre, p.libelle as lePublic, r.libelle as rayon ";
        $requete .= "from revue l join document d on l.id=d.id ";
        $requete .= "join genre g on g.id=d.idGenre ";
        $requete .= "join public p on p.id=d.idPublic ";
        $requete .= "join rayon r on r.id=d.idRayon ";
        $requete .= "order by titre ";
        return $this->conn->queryBDD($requete);
    }	

    /**
     * récupère tous les exemplaires d'une revue
     * @param array|null $champs 
     * @return array|null
     */
    private function selectExemplairesRevue(?array $champs) : ?array{
        if(empty($champs)){
            return null;
        }
        if(!array_key_exists('id', $champs)){
            return null;
        }
        $champNecessaire['id'] = $champs['id'];
        $requete = "Select e.id, e.numero, e.dateAchat, e.photo, e.idEtat ";
        $requete .= "from exemplaire e join document d on e.id=d.id ";
        $requete .= "where e.id = :id ";
        $requete .= "order by e.dateAchat DESC";
        return $this->conn->queryBDD($requete, $champNecessaire);
    }		    
    
}
