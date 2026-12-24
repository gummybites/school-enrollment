<?php

namespace App\Models;

use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Model;

class SectionModel extends Model
{
    public const DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    protected $table         = 'sections';
    protected $allowedFields = ['term_id', 'subject_id', 'code', 'instructor', 'days', 'start_time', 'end_time', 'room', 'capacity'];
    protected $validationRules = [
        'subject_id' => 'required|is_not_unique[subjects.id]',
        'code'       => 'required|max_length[20]',
        'instructor' => 'required|max_length[120]',
        'days'       => 'required',
        'start_time' => 'required|regex_match[/^([01]\d|2[0-3]):[0-5]\d$/]',
        'end_time'   => 'required|regex_match[/^([01]\d|2[0-3]):[0-5]\d$/]',
        'room'       => 'required|max_length[30]',
        'capacity'   => 'required|is_natural_no_zero|less_than_equal_to[500]',
    ];

    public function forTerm(int $termId): array
    {
        return $this->select('sections.*, subjects.code AS subject_code, subjects.title')
            ->join('subjects', 'subjects.id = sections.subject_id')
            ->where('term_id', $termId)->orderBy('subjects.code')->orderBy('sections.code')
            ->findAll();
    }

    /** @return list<string> errors; empty means saved */
    public function saveSection(?int $id, array $data): array
    {
        if (! $this->validate($data)) {
            return array_values($this->errors());
        }
        if ($data['start_time'] >= $data['end_time']) {
            return ['End time must be after start time'];
        }

        $this->db->transException(true)->transBegin();

        try {
            if ($id === null) {
                $this->db->table('sections')->insert($data);
            } else {
                // Lock the row so nobody can enroll between the check and the write.
                $old = $this->db->query('SELECT * FROM sections WHERE id = ? FOR UPDATE', [$id])->getRowArray();

                if ($data['capacity'] < $old['enrolled_count']) {
                    $this->db->transRollback();

                    return ["Capacity cannot go below the {$old['enrolled_count']} already enrolled"];
                }

                $moved = (int) $data['subject_id'] !== (int) $old['subject_id']
                    || $data['days'] !== $old['days']
                    || $data['start_time'] !== substr($old['start_time'], 0, 5)
                    || $data['end_time'] !== substr($old['end_time'], 0, 5);
                if ($moved && $old['enrolled_count'] > 0) {
                    $this->db->transRollback();

                    return ['Subject and schedule cannot change while students are enrolled'];
                }

                unset($data['term_id']);
                $this->db->table('sections')->where('id', $id)->update($data);
            }
            $this->db->transCommit();
        } catch (DatabaseException $e) {
            $this->db->transRollback();
            $this->db->resetTransStatus();

            if ($e->getCode() === 1062) {
                return ['That subject already has a section with this code'];
            }

            throw $e;
        }

        return [];
    }
}
