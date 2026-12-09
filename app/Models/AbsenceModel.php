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
}