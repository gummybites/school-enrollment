<?php

namespace App\Models;

use App\Libraries\PrerequisiteGraph;
use CodeIgniter\Model;

class SubjectModel extends Model
{
    protected $table         = 'subjects';
    protected $allowedFields = ['code', 'title', 'units', 'lab_units'];
    protected $validationRules = [
        'id'        => 'permit_empty|is_natural_no_zero',
        'code'      => 'required|max_length[20]|is_unique[subjects.code,id,{id}]',
        'title'     => 'required|max_length[120]',
        'units'     => 'required|is_natural_no_zero|less_than_equal_to[6]',
        'lab_units' => 'required|is_natural|less_than_equal_to[6]',
    ];

    public function withPrerequisites(): array
    {
        $codes = [];

        foreach ($this->db->table('subject_prerequisites p')->select('p.subject_id, j.code')
            ->join('subjects j', 'j.id = p.prerequisite_id')->orderBy('j.code')->get()->getResultArray() as $row) {
            $codes[$row['subject_id']][] = $row['code'];
        }

        return array_map(
            static fn (array $s): array => $s + ['prerequisites' => $codes[$s['id']] ?? []],
            $this->orderBy('code')->findAll(),
        );
    }

    /** @return array<int, list<int>> */
    public function graph(): array
    {
        $graph = [];

        foreach ($this->db->table('subject_prerequisites')->get()->getResultArray() as $row) {
            $graph[(int) $row['subject_id']][] = (int) $row['prerequisite_id'];
        }

        return $graph;
    }

    /**
     * Saves a subject and its prerequisites together.
     *
     * @param list<int> $prerequisites
     *
     * @return array{0: int|null, 1: list<string>} id on success, otherwise errors
     */
    public function saveWithPrerequisites(?int $id, array $data, array $prerequisites): array
    {
        if ($id !== null) {
            $old = $this->find($id);
            $taken = $this->db->table('enrollment_subjects')->where('subject_id', $id)->countAllResults() > 0;
            if ($taken && ((int) $old['units'] !== (int) $data['units'] || (int) $old['lab_units'] !== (int) $data['lab_units'])) {
                return [null, ['Units cannot change while students are enrolled in this subject']];
            }
            if ((new PrerequisiteGraph())->createsCycle($this->graph(), $id, $prerequisites)) {
                return [null, ['Those prerequisites would form a loop']];
            }
        }

        $this->db->transStart();

        if ($id === null) {
            $saved = $this->insert($data, true);
        } else {
            $saved = $this->update($id, $data + ['id' => $id]) ? $id : false;
        }

        if ($saved === false) {
            $this->db->transRollback();

            return [null, array_values($this->errors())];
        }

        $this->db->table('subject_prerequisites')->where('subject_id', $saved)->delete();
        foreach (array_unique($prerequisites) as $prerequisite) {
            $this->db->table('subject_prerequisites')->insert(['subject_id' => $saved, 'prerequisite_id' => $prerequisite]);
        }

        $this->db->transComplete();

        return $this->db->transStatus() ? [(int) $saved, []] : [null, ['Could not save the subject']];
    }
}
