<?php

namespace advancedAuthorBox\Foundation;

class LoadAssets
{
	public function admin()
	{
		Vite::enqueueScript('advancedauthorbox-script-boot', 'js/admin/main.js',[], ADVANCEDAUTHORBOX_VERSION, true);
	}
  
}
