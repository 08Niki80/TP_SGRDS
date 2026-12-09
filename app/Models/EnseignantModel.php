<?php

namespace App\Models;

use CodeIgniter\Model;

class EnseignantModel extends Model
{
    protected $table      = 'enseignant';
    protected $primaryKey = 'code_enseignant';

    protected $useAutoIncrement = false;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'code_enseignant',
        'nom',
        'prenom',
        'email',
        'password',
        'fonction',
        'reset_token',
        'reset_expires',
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
        return $this->orderBy('nom', 'ASC')->orderBy('prenom', 'ASC')->findAll();
    }

    public function getEnseignant($codeEnseignant)
    {
        return $this->find($codeEnseignant);
    }

    public function getByEmail($email)
    {
        return $this->where('email', $email)->first();
    }

    public function getByResetToken($token)
    {
        return $this->where('reset_token', $token)->first();
    }

    public function creerEnseignant($data)
    {
        return $this->insert($data);
    }

    public function majEnseignant($codeEnseignant, $data)
    {
        return $this->update($codeEnseignant, $data);
    }

    public function supprimerEnseignant($codeEnseignant)
    {
        return $this->delete($codeEnseignant);
    }
}