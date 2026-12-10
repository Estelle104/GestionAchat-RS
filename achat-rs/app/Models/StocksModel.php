<?php 

namespace App\Models;

use CodeIgniter\Model;

class StocksModel extends Model
{
    protected $table = 'stocks';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_produit',
        'qte',
        'id_etat',
    ];


    public function getStock() : array
    {
        return $this->db->table('stocks s')
            ->select('s.id, s.qte, s.id_etat, p.id AS id_produit, p.libelle AS produit, e.libelle AS etat')
            ->join('produits p', 'p.id = s.id_produit')
            ->join('etat_global e', 'e.id = s.id_etat')
            ->orderBy('p.libelle')
            ->get()
            ->getResultArray();
    }
}