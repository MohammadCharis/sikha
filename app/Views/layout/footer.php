    <?php $session = session();
$loggedIn          = (bool) $session->get('user_id'); ?>
    <?php if ($loggedIn): ?>
            </main><!-- /content-area -->
        </div><!-- /main-content -->
    </div><!-- /layout-wrapper -->
    <?php endif; ?>
    </div><!-- /root -->

</body>
</html>
