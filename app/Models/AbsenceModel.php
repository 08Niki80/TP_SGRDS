<?php

namespace App\Models;

use CodeIgniter\Model;

class AbsenceModel extends Model
{
    protected $table      = 'absence';
    protected $primaryKey = 'code_etudiant';

    protected $useAutoIncrement = false;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = ['code_etudiant', 'id_ds', 'absence_justifie', 'mail_envoye'];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    public function getAll()
    {
        return $this->findAll();
    }

    public function getAbsence($codeEtudiant, $idDs)
    {
        return $this->where([
            'code_etudiant' => $codeEtudiant,
            'id_ds'         => $idDs,
        ])->first();
    }

    public function getByEtudiant($codeEtudiant)
    {
        return $this->where('code_etudiant', $codeEtudiant)->findAll();
    }

    public function getByDs($idDs)
    {
        return $this->where('id_ds', $idDs)->findAll();
    }

    public function creerAbsence($data)
    {
        return $this->insert($data);
    }

    public function majAbsence($codeEtudiant, $idDs, $data)
    {
        return $this->where([
            'code_etudiant' => $codeEtudiant,
            'id_ds'         => $idDs,
        ])->set($data)->update();
    }

    public function supprimerAbsence($codeEtudiant, $idDs)
    {
        return $this->where([
            'code_etudiant' => $codeEtudiant,
            'id_ds'         => $idDs,
        ])->delete();
    }

    // -------------------------------------------------------------------
    //  Méthodes reprises de l'ancien AbsentModel
    //  Colonnes adaptées : code -> code_etudiant, absencejustifie -> absence_justifie,
    //  rattrape -> mail_envoye (étudiant convoqué au rattrapage = mail envoyé).
    //  Ces deux colonnes sont des booléens PostgreSQL : on convertit les 0/1 en bool.
    //  removeAbsent et getAbsencesByDs ne sont pas recopiées :
    //  supprimerAbsence et getByDs ci-dessus font la même chose.
    // -------------------------------------------------------------------

    /**
     * Marque un étudiant comme absent pour un DS
     */
    public function markAbsent(int $idDs, string $codeEtudiant, int $justified = 0): bool
    {
        $data = [
            'id_ds' => $idDs,
            'code_etudiant' => $codeEtudiant,
            'absence_justifie' => (bool) $justified,
            'mail_envoye' => false
        ];

        try {
            $this->db->table($this->table)->insert($data);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Met à jour le statut de justification
     */
    public function updateJustification(int $idDs, string $codeEtudiant, int $justified): bool
    {
        return $this->where('id_ds', $idDs)
                    ->where('code_etudiant', $codeEtudiant)
                    ->set('absence_justifie', (bool) $justified)
                    ->update();
    }

    /**
     * Vérifie si un étudiant est absent pour un DS
     */
    public function isAbsent(int $idDs, string $codeEtudiant): bool
    {
        return $this->where('id_ds', $idDs)
                    ->where('code_etudiant', $codeEtudiant)
                    ->countAllResults() > 0;
    }

    /**
     * Compte les absences pour un DS
     */
    public function countAbsencesByDs(int $idDs): int
    {
        return $this->where('id_ds', $idDs)->countAllResults();
    }

    /**
     * Compte les absences justifiées pour un DS
     */
    public function countJustifiedAbsencesByDs(int $idDs): int
    {
        return $this->where('id_ds', $idDs)
                    ->where('absence_justifie', true)
                    ->countAllResults();
    }

    /**
     * Convoque (1) ou retire (0) un étudiant du rattrapage
     */
    public function markForMakeup(int $idDs, string $codeEtudiant, int $rattrape = 1): bool
    {
        return $this->where('id_ds', $idDs)
                    ->where('code_etudiant', $codeEtudiant)
                    ->set('mail_envoye', (bool) $rattrape)
                    ->update();
    }
}
