<?php

namespace App\Models;

use CodeIgniter\Model;

class EnseignantRessourceModel extends Model
{
    protected $table      = 'enseignant_ressource';
    protected $primaryKey = 'code_enseignant';

    protected $useAutoIncrement = false;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = ['code_enseignant', 'cod_ressource'];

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

    public function getRessourcesByEnseignant($codeEnseignant)
    {
        return $this->where('code_enseignant', $codeEnseignant)->findAll();
    }

    public function getEnseignantsByRessource($codRessource)
    {
        return $this->where('cod_ressource', $codRessource)->findAll();
    }

    public function associer($codeEnseignant, $codRessource)
    {
        return $this->insert([
            'code_enseignant' => $codeEnseignant,
            'cod_ressource'   => $codRessource,
        ]);
    }

    public function dissocier($codeEnseignant, $codRessource)
    {
        return $this->where([
            'code_enseignant' => $codeEnseignant,
            'cod_ressource'   => $codRessource,
        ])->delete();
    }
}