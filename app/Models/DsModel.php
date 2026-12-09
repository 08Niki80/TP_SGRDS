<?php

namespace App\Models;

use CodeIgniter\Model;

class DsModel extends Model
{
    protected $table      = 'ds';
    protected $primaryKey = 'id_ds';

    protected $useAutoIncrement = true;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'date_ds',
        'heure_debut',
        'duree_minutes',
        'type_exam',
        'etat',
        'id_semestre',
        'code_ressource',
        'code_enseignant',
        'id_rattrapage',
    ];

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
        return $this->orderBy('date_ds', 'DESC')->findAll();
    }

    public function getDs($idDs)
    {
        return $this->find($idDs);
    }

    public function getBySemestre($idSemestre)
    {
        return $this->where('id_semestre', $idSemestre)->orderBy('date_ds', 'DESC')->findAll();
    }

    public function getByEnseignant($codeEnseignant)
    {
        return $this->where('code_enseignant', $codeEnseignant)->orderBy('date_ds', 'DESC')->findAll();
    }

    public function getByRessource($codRessource)
    {
        return $this->where('code_ressource', $codRessource)->orderBy('date_ds', 'DESC')->findAll();
    }

    public function getByRattrapage($idRattrapage)
    {
        return $this->where('id_rattrapage', $idRattrapage)->findAll();
    }

    public function creerDs($data)
    {
        return $this->insert($data);
    }

    public function majDs($idDs, $data)
    {
        return $this->update($idDs, $data);
    }

    public function supprimerDs($idDs)
    {
        return $this->delete($idDs);
    }
}