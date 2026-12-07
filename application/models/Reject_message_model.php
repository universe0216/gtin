<?php
defined('BASEPATH') OR exit('No direct script access allowed');

#[\AllowDynamicProperties]
class Reject_message_model extends CI_Model {

	protected $table = 'reject_messages';

	public function get_all()
	{
		return $this->db
			->order_by('id', 'ASC')
			->get($this->table)
			->result_array();
	}

	public function get($id)
	{
		$row = $this->db
			->where('id', (int) $id)
			->get($this->table)
			->row_array();

		return $row ?: NULL;
	}

	public function insert(array $data)
	{
		$now = date('Y-m-d H:i:s');
		$payload = array(
			'content'    => $data['content'],
			'condition'  => $data['condition'],
			'created_at' => $now,
			'updated_at' => $now,
		);

		if ( ! $this->db->insert($this->table, $payload))
		{
			return FALSE;
		}

		return (int) $this->db->insert_id();
	}

	public function update($id, array $data)
	{
		return $this->db
			->where('id', (int) $id)
			->update($this->table, array(
				'content'    => $data['content'],
				'condition'  => $data['condition'],
				'updated_at' => date('Y-m-d H:i:s'),
			));
	}

	public function delete($id)
	{
		return $this->db
			->where('id', (int) $id)
			->delete($this->table);
	}
}
