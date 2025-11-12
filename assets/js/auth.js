// Delipayroll Authentication System
// Simple session management for the admin dashboard

class DelipayrollAuth {
    static SESSION_KEY = 'delipayroll_auth';
    static USER_KEY = 'delipayroll_user';
    static OFFICE_KEY = 'delipayroll_office';
    static DISPLAY_NAME_KEY = 'delipayroll_display_name';
    static LOGIN_TIME_KEY = 'delipayroll_login_time';
    static SESSION_DURATION = 24 * 60 * 60 * 1000; // 24 hours
    
    // Valid credentials per office
    static CREDENTIALS = {
        'admin_bissonnet': {
            password: '$BissonnetDeliPayroll2025',
            office: 'Bissonnet',
            displayName: 'Administrador Bissonnet'
        },
        'admin_dallas': {
            password: '$DallasDeliPayroll2025',
            office: 'Dallas',
            displayName: 'Administrador Dallas'
        },
        'admin_west': {
            password: '$WestDeliPayroll2025',
            office: 'West',
            displayName: 'Administrador West'
        }
    };
    
    // Check if user is authenticated
    static isAuthenticated() {
        const auth = sessionStorage.getItem(this.SESSION_KEY);
        const loginTime = sessionStorage.getItem(this.LOGIN_TIME_KEY);
        
        if (!auth || auth !== 'authenticated') {
            return false;
        }
        
        // Check session expiration
        if (loginTime) {
            const currentTime = new Date().getTime();
            const sessionAge = currentTime - parseInt(loginTime);
            
            if (sessionAge > this.SESSION_DURATION) {
                this.logout();
                return false;
            }
        }
        
        return true;
    }
    
    // Authenticate user
    static authenticate(username, password) {
        const userCredentials = this.CREDENTIALS[username];
        
        if (userCredentials && password === userCredentials.password) {
            sessionStorage.setItem(this.SESSION_KEY, 'authenticated');
            sessionStorage.setItem(this.USER_KEY, username);
            sessionStorage.setItem(this.OFFICE_KEY, userCredentials.office);
            sessionStorage.setItem(this.DISPLAY_NAME_KEY, userCredentials.displayName);
            sessionStorage.setItem(this.LOGIN_TIME_KEY, new Date().getTime().toString());
            return true;
        }
        return false;
    }
    
    // Get current user
    static getCurrentUser() {
        return sessionStorage.getItem(this.USER_KEY) || 'admin';
    }
    
    // Get current office
    static getCurrentOffice() {
        return sessionStorage.getItem(this.OFFICE_KEY) || '';
    }
    
    // Get display name
    static getDisplayName() {
        return sessionStorage.getItem(this.DISPLAY_NAME_KEY) || 'Administrador';
    }
    static getCurrentUser() {
        return sessionStorage.getItem(this.USER_KEY) || 'admin';
    }
    
    // Get login time
    static getLoginTime() {
        const loginTime = sessionStorage.getItem(this.LOGIN_TIME_KEY);
        return loginTime ? new Date(parseInt(loginTime)) : null;
    }
    
    // Logout user
    static logout() {
        sessionStorage.removeItem(this.SESSION_KEY);
        sessionStorage.removeItem(this.USER_KEY);
        sessionStorage.removeItem(this.OFFICE_KEY);
        sessionStorage.removeItem(this.DISPLAY_NAME_KEY);
        sessionStorage.removeItem(this.LOGIN_TIME_KEY);
    }
    
    // Get session info
    static getSessionInfo() {
        if (!this.isAuthenticated()) {
            return null;
        }
        
        const loginTime = this.getLoginTime();
        const currentTime = new Date();
        const sessionAge = currentTime.getTime() - loginTime.getTime();
        const remainingTime = this.SESSION_DURATION - sessionAge;
        
        return {
            user: this.getCurrentUser(),
            loginTime: loginTime,
            sessionAge: sessionAge,
            remainingTime: Math.max(0, remainingTime),
            expiresAt: new Date(loginTime.getTime() + this.SESSION_DURATION)
        };
    }
}

// Auto-logout warning (optional)
function checkSessionExpiration() {
    if (DelipayrollAuth.isAuthenticated()) {
        const sessionInfo = DelipayrollAuth.getSessionInfo();
        
        // Warning when 30 minutes left
        if (sessionInfo.remainingTime <= 30 * 60 * 1000 && sessionInfo.remainingTime > 29 * 60 * 1000) {
            if (typeof showAlert === 'function') {
                showAlert('Su sesión expirará en 30 minutos. Guarde su trabajo.', 'warning');
            }
        }
        
        // Warning when 5 minutes left
        if (sessionInfo.remainingTime <= 5 * 60 * 1000 && sessionInfo.remainingTime > 4 * 60 * 1000) {
            if (typeof showAlert === 'function') {
                showAlert('Su sesión expirará en 5 minutos. Guarde su trabajo urgentemente.', 'danger');
            }
        }
    }
}

// Check session every minute
if (typeof window !== 'undefined') {
    setInterval(checkSessionExpiration, 60 * 1000);
}
