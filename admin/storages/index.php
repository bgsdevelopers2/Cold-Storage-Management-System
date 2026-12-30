<?php require_admin_role(false); ?>
<style>
    .img-thumb-path{
        width:100px;
        height:80px;
        object-fit:scale-down;
        object-position:center center;
    }
</style>
<div class="card card-outline card-primary rounded-0 shadow">
	<div class="card-header">
		<h3 class="card-title">List of Storages</h3>
		<div class="card-tools">
			<a href="javascript:void(0)" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span> Add New Storage</a>
		</div>
	</div>
	<div class="card-body">
		<div class="container-fluid">
			<table class="table table-hover table-striped">
				<colgroup>
					<col width="5%">
					<col width="20%">
					<col width="15%">
					<col width="25%">
					<col width="15%">
					<col width="10%">
					<col width="10%">
				</colgroup>
				<thead>
					<tr>
						<th>#</th>
						<th>Date Created</th>
						<th>Images</th>
						<th>Name</th>
						<th>Cost</th>
						<th>Status</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$qry = $conn->query('SELECT * FROM storage_list ORDER BY name ASC, id ASC');
						if ($qry):
							while ($row = $qry->fetch_assoc()):
					?>
						<tr>
							<td class="text-center"><?= $i++ ?></td>
							<td><?= e(date('Y-m-d H:i', strtotime($row['date_created']))) ?></td>
							<td class="text-center">
								<img src="<?= e(validate_image($row['thumbnail_path'] ?? '')) ?>" alt="Storage Image" class="img-thumbnail bg-gradient-dark img-thumb-path">
							</td>
							<td><?= e(ucwords($row['name'])) ?></td>
							<td class="text-right"><?= number_format((float)$row['cost'], 2) ?></td>
							<td class="text-center">
								<?php
									if ((int)$row['status'] === 1) {
										echo "<span class='badge badge-success badge-pill'>Available</span>";
									} else {
										echo "<span class='badge badge-warning badge-pill'>Unavailable</span>";
									}
								?>
							</td>
							<td align="center">
								<button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
									Action
									<span class="sr-only">Toggle Dropdown</span>
								</button>
								<div class="dropdown-menu" role="menu">
									<a class="dropdown-item view_data" href="javascript:void(0)" data-id="<?= (int)$row['id'] ?>"><span class="fa fa-eye text-dark"></span> View</a>
									<div class="dropdown-divider"></div>
									<a class="dropdown-item edit_data" href="javascript:void(0)" data-id="<?= (int)$row['id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
									<div class="dropdown-divider"></div>
									<a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?= (int)$row['id'] ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
								</div>
							</td>
						</tr>
					<?php
							endwhile;
						endif;
					?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<script>
	$(document).ready(function(){
		$('#create_new').click(function(){
			uni_modal("Add New Storage/Program", "storages/manage_storage.php", 'mid-large');
		});
		$('.edit_data').click(function(){
			uni_modal("Update Storage Details", "storages/manage_storage.php?id=" + encodeURIComponent($(this).attr('data-id')), 'mid-large');
		});
		$('.delete_data').click(function(){
			_conf("Are you sure to delete this Storage permanently?", "delete_storage", [parseInt($(this).attr('data-id'), 10)]);
		});
		$('.view_data').click(function(){
			uni_modal("Storage Details", "storages/view_storage.php?id=" + encodeURIComponent($(this).attr('data-id')), 'mid-large');
		});
		$('.table td, .table th').addClass('py-1 px-2 align-middle');
		$('.table').dataTable({
			columnDefs: [
				{ orderable: false, targets: 6 }
			]
		});

		$("#uni_modal").on('shown.bs.modal', function(){
			if ($('.summernote').length > 0) {
				$('.summernote').summernote({
					height: '30vh',
					toolbar: [
						['style', ['style']],
						['font', ['bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear']],
						['fontname', ['fontname']],
						['fontsize', ['fontsize']],
						['color', ['color']],
						['para', ['ol', 'ul', 'paragraph', 'height']],
						['table', ['table']],
						['insert', ['link']],
						['view', ['undo', 'redo', 'fullscreen', 'codeview', 'help']]
					]
				});
			}
		});
	});
	function delete_storage($id){
		start_loader();
		$.ajax({
			url: _base_url_ + "classes/Master.php?f=delete_storage",
			method: "POST",
			data: {id: $id},
			dataType: "json",
			error: function(err){
				console.log(err);
				alert_toast("An error occurred.", 'error');
				end_loader();
			},
			success: function(resp){
				if(typeof resp === 'object' && resp.status === 'success'){
					location.reload();
				}else{
					alert_toast((resp && resp.msg) ? resp.msg : "An error occurred.", 'error');
					end_loader();
				}
			}
		});
	}
</script>
