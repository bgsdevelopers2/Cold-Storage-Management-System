<?php 
$uid = (int)$_settings->userdata('id');
$meta = $conn->fetchOne('SELECT id, firstname, middlename, lastname, username, avatar, type FROM users WHERE id = ?', [$uid]) ?? [];
?>
<?php if ($_settings->chk_flashdata('success')): ?>
<script>
	alert_toast(<?= json_encode((string)$_settings->flashdata('success')) ?>, 'success');
</script>
<?php endif; ?>
<div class="card card-outline card-primary">
	<div class="card-body">
		<div class="container-fluid">
			<div id="msg"></div>
			<form action="" id="manage-user">	
				<input type="hidden" name="id" value="<?= (int)$uid ?>">
				<input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
				<div class="form-group">
					<label for="firstname">First Name</label>
					<input type="text" name="firstname" id="firstname" class="form-control" value="<?= e($meta['firstname'] ?? '') ?>" required>
				</div>
				<div class="form-group">
					<label for="lastname">Last Name</label>
					<input type="text" name="lastname" id="lastname" class="form-control" value="<?= e($meta['lastname'] ?? '') ?>" required>
				</div>
				<div class="form-group">
					<label for="username">Username</label>
					<input type="text" name="username" id="username" class="form-control" value="<?= e($meta['username'] ?? '') ?>" required autocomplete="off">
				</div>
				<div class="form-group">
					<label for="password">Password</label>
					<input type="password" name="password" id="password" class="form-control" value="" autocomplete="off">
					<small><i>Leave this blank if you dont want to change the password.</i></small>
				</div>
				<div class="form-group">
					<label for="customFile" class="control-label">Avatar</label>
					<div class="custom-file">
		              <input type="file" class="custom-file-input rounded-circle" id="customFile" name="img" accept="image/png,image/jpeg" onchange="displayImg(this,$(this))">
		              <label class="custom-file-label" for="customFile">Choose file</label>
		            </div>
				</div>
				<div class="form-group d-flex justify-content-center">
					<img src="<?= e(validate_image($meta['avatar'] ?? '')) ?>" alt="Avatar" id="cimg" class="img-fluid img-thumbnail">
				</div>
			</form>
		</div>
	</div>
	<div class="card-footer">
		<div class="col-md-12">
			<div class="row">
				<button class="btn btn-sm btn-primary" form="manage-user">Update</button>
			</div>
		</div>
	</div>
</div>
<style>
	img#cimg{
		height: 15vh;
		width: 15vh;
		object-fit: cover;
		border-radius: 100% 100%;
	}
</style>
<script>
	function displayImg(input, _this) {
	    if (input.files && input.files[0]) {
	        var reader = new FileReader();
	        reader.onload = function (e) {
	        	$('#cimg').attr('src', e.target.result);
	        };
	        reader.readAsDataURL(input.files[0]);
	    }
	}
	$('#manage-user').submit(function(e){
		e.preventDefault();
		start_loader();
		$('#msg').html('');
		$.ajax({
			url: _base_url_ + 'classes/Users.php?f=save',
			data: new FormData($(this)[0]),
		    cache: false,
		    contentType: false,
		    processData: false,
		    method: 'POST',
		    dataType: 'json',
			error: function(err){
				console.log(err);
				$('#msg').html('<div class="alert alert-danger">An error occurred while updating account.</div>');
				end_loader();
			},
			success: function(resp){
				if(resp && (resp.status === 'success' || resp.code === 1)){
					location.reload();
				}else{
					var msg = (resp && resp.msg) ? resp.msg : 'Username already exists';
					$('#msg').html($('<div class="alert alert-danger"></div>').text(msg));
					end_loader();
				}
			}
		});
	});
</script>
