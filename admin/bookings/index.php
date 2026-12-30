<style>
    .img-avatar{
        width:45px;
        height:45px;
        object-fit:cover;
        object-position:center center;
        border-radius:100%;
    }
</style>
<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">List of Booking</h3>
	</div>
	<div class="card-body">
		<div class="container-fluid">
			<table class="table table-hover table-striped">
				<colgroup>
					<col width="5%">
					<col width="15%">
					<col width="15%">
					<col width="20%">
					<col width="20%">
					<col width="15%">
					<col width="10%">
				</colgroup>
				<thead>
					<tr>
						<th>#</th>
						<th>Date Created</th>
						<th>Booking Code</th>
						<th>Client's Name</th>
						<th>Storage Name</th>
						<th>Status</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$qry = $conn->query('SELECT b.*, s.name AS storage FROM booking_list b INNER JOIN storage_list s ON b.storage_id = s.id ORDER BY b.status ASC, b.date_created DESC, b.id DESC');
						if ($qry):
							while ($row = $qry->fetch_assoc()):
					?>
						<tr>
							<td class="text-center"><?= $i++ ?></td>
							<td><?= e(date('Y-m-d H:i', strtotime($row['date_created']))) ?></td>
							<td><?= e($row['book_code']) ?></td>
							<td><?= e(ucwords($row['client_name'])) ?></td>
							<td><?= e(ucwords($row['storage'])) ?></td>
							<td class="text-center">
								<?php
									switch ((int)$row['status']) {
										case 1:
											echo "<span class='badge badge-primary badge-pill'>Confirmed</span>";
											break;
										case 2:
											echo "<span class='badge badge-danger badge-pill'>Cancelled</span>";
											break;
										default:
											echo "<span class='badge badge-secondary badge-pill'>Pending</span>";
											break;
									}
								?>
							</td>
							<td align="center">
								<button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
									Action
									<span class="sr-only">Toggle Dropdown</span>
								</button>
								<div class="dropdown-menu" role="menu">
									<a class="dropdown-item" href="./?page=bookings/view_details&id=<?= (int)$row['id'] ?>"><span class="fa fa-window-restore text-gray"></span> View</a>
									<div class="dropdown-divider"></div>
									<a class="dropdown-item update_status" href="javascript:void(0)" data-id="<?= (int)$row['id'] ?>" data-status="<?= (int)$row['status'] ?>" data-code="<?= e($row['book_code']) ?>"><span class="fa fa-check text-dark"></span> Update Status</a>
									<div class="dropdown-divider"></div>
									<a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?= (int)$row['id'] ?>" data-code="<?= e($row['book_code']) ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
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
		$('.delete_data').click(function(){
			var code = $('<div>').text($(this).attr('data-code')).html();
			_conf("Are you sure to delete <b>" + code + "</b> from booking list permanently?", "delete_booking", [parseInt($(this).attr('data-id'), 10)]);
		});
		$('.update_status').click(function(){
			var code = $('<div>').text($(this).attr('data-code')).html();
			uni_modal("Update <b>" + code + "'s</b> Status", "bookings/update_status.php?id=" + encodeURIComponent($(this).attr('data-id')), "mid-large");
		});
		$('.table td,.table th').addClass('py-1 px-2 align-middle');
		$('.table').dataTable({
			columnDefs: [
				{ orderable: false, targets: 6 }
			]
		});
	});
	function delete_booking($id){
		start_loader();
		$.ajax({
			url: _base_url_ + "classes/Master.php?f=delete_booking",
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
